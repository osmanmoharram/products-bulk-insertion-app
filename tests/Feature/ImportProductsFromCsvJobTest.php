<?php

namespace Tests\Feature;

use App\Enums\Unit;
use App\Jobs\ImportProductsFromCsvJob;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportProductsFromCsvJobTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::makeDirectory('imports');
    }

    public function test_job_imports_valid_csv_file_successfully()
    {
        $user = User::factory()->create();

        // Create a valid CSV file
        $csvContent = $this->createValidCsvContent();
        $filePath = $this->createTestCsvFile($csvContent);

        // Dispatch the job
        $job = new ImportProductsFromCsvJob($user->id, $filePath);
        $job->handle();

        // Assert products were created
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseCount('product_translations', 4); // 2 products × 2 translations each
        $this->assertDatabaseCount('product_prices', 2);

        // Check first product
        $product1 = Product::where('sku', 'TEST001')->first();
        $this->assertNotNull($product1);
        $this->assertEquals($user->id, $product1->user_id);
        $this->assertEquals(125.25, $product1->weight);
        $this->assertEquals(Unit::KG, $product1->weight_unit);

        // Check translations
        $this->assertDatabaseHas('product_translations', [
            'product_id' => $product1->id,
            'locale' => 'en',
            'name' => 'Test Product 1',
        ]);

        $this->assertDatabaseHas('product_translations', [
            'product_id' => $product1->id,
            'locale' => 'ar',
            'name' => 'منتج تجريبي 1',
        ]);

        // Check price
        $this->assertDatabaseHas('product_prices', [
            'product_id' => $product1->id,
            'price' => 29.99,
            'currency' => 'USD',
        ]);
    }

    public function test_job_updates_existing_products()
    {
        $user = User::factory()->create();

        // Create existing product
        $existingProduct = Product::factory()->create([
            'user_id' => $user->id,
            'sku' => 'PROD-001',
            'weight' => 50,
            'weight_unit' => 'g',
        ]);

        $existingProduct->translations()->create([
            'locale' => 'ar',
            'name' => 'منتج محدث',
        ]);

        $existingProduct->price()->create([
            'price' => 29.99,
            'currency' => 'USD',
        ]);

        // Create CSV with same SKU but different data
        $csvContent = "sku,weight,weight_unit,name_ar,price,currency\n".
        "PROD-001,200,g,منتج محدث,39.99,USD\n";
        $filePath = $this->createTestCsvFile($csvContent);

        // Dispatch the job
        $job = new ImportProductsFromCsvJob($user->id, $filePath);
        $job->handle();

        // Assert product was updated, not created
        $this->assertDatabaseCount('products', 1);

        $updatedProduct = $existingProduct->fresh();

        $this->assertEquals(200.0, $updatedProduct->weight);
        $this->assertEquals(39.99, $updatedProduct->price->price);
    }

    public function test_job_handles_missing_file_gracefully()
    {
        $user = User::factory()->create();

        // Use non-existent file path
        $filePath = storage_path('app/imports/nonexistent.csv');

        // Dispatch the job
        $job = new ImportProductsFromCsvJob($user->id, $filePath);
        $job->handle();

        // Assert no products were created
        $this->assertDatabaseCount('products', 0);

        // Assert failure was logged (activity log should contain failure)
        $this->assertDatabaseHas('activity_log', [
            'description' => 'فشل في معالجة الملف: الملف غير موجود أو صيغة الملف غير صحيحة',
        ]);
    }

    public function test_job_validates_csv_data_correctly()
    {
        $user = User::factory()->create();

        // Create CSV with invalid data
        $csvContent = "sku,weight,weight_unit,name_ar,price,currency\nINVALID_SKU,,invalid_unit,,invalid_price,INVALID_CURRENCY\n";
        $filePath = $this->createTestCsvFile($csvContent);

        // Dispatch the job
        $job = new ImportProductsFromCsvJob($user->id, $filePath);
        $job->handle();

        // Assert no products were created due to validation errors
        $this->assertDatabaseCount('products', 0);
    }

    public function test_job_handles_duplicate_skus_within_csv()
    {
        $user = User::factory()->create();

        // Create CSV with duplicate SKUs
        $csvContent = "sku,weight,weight_unit,name_ar,price,currency\nPROD-001,100,g,منتج 1,29.99,USD\nPROD-001,200,kg,منتج 2,39.99,USD\n";
        $filePath = $this->createTestCsvFile($csvContent);

        // Dispatch the job
        $job = new ImportProductsFromCsvJob($user->id, $filePath);
        $job->handle();

        // Assert only one product was created (last one should win)
        $this->assertDatabaseCount('products', 1);

        $product = Product::where('sku', 'PROD-001')->first();
        $this->assertEquals(200, $product->weight); // Last entry
        $this->assertEquals(Unit::KG, $product->weight_unit);
    }

    public function test_job_handles_optional_fields()
    {
        $user = User::factory()->create();

        // Create CSV with minimal required fields
        $csvContent = "sku,weight,weight_unit,name_ar,price,currency\nMIN001,50,g,منتج بسيط,19.99,SAR\n";
        $filePath = $this->createTestCsvFile($csvContent);

        // Dispatch the job
        $job = new ImportProductsFromCsvJob($user->id, $filePath);
        $job->handle();

        // Assert product was created with only required fields
        $this->assertDatabaseCount('products', 1);
        $this->assertDatabaseCount('product_translations', 1); // Only Arabic translation

        $product = Product::where('sku', 'MIN001')->first();
        $this->assertNotNull($product);
        $this->assertNull($product->length);
        $this->assertNull($product->height);
        $this->assertNull($product->dimensions_unit);
    }

    public function test_job_sends_notification_on_completion()
    {
        Notification::fake();

        $user = User::factory()->create();

        // Create a valid CSV file
        $csvContent = $this->createValidCsvContent();
        $filePath = $this->createTestCsvFile($csvContent);

        // Dispatch the job
        $job = new ImportProductsFromCsvJob($user->id, $filePath);
        $job->handle();

        // Assert notification was sent
        Notification::assertSentTo($user, \App\Notifications\ImportCsvFileProcessNotification::class);
    }

    public function test_job_handles_large_files_efficiently()
    {
        $user = User::factory()->create();

        // Create a CSV with many rows to test efficiency
        $rows = [];
        $rows[] = 'sku,weight,weight_unit,name_ar,price,currency';

        for ($i = 1; $i <= 100; $i++) {
            $rows[] = "BULK{$i},".($i * 10).",g,منتج {$i},".($i * 5).'.99,USD';
        }

        $csvContent = implode("\n", $rows);
        $filePath = $this->createTestCsvFile($csvContent);

        // Measure execution time
        $startTime = microtime(true);

        $job = new ImportProductsFromCsvJob($user->id, $filePath);
        $job->handle();

        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        // Assert all products were created
        $this->assertDatabaseCount('products', 100);

        // Assert it completed within reasonable time (less than 30 seconds for 100 rows)
        $this->assertLessThan(30, $executionTime);
    }

    public function test_job_respects_user_ownership()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        // Create CSV file
        $csvContent = $this->createValidCsvContent();
        $filePath = $this->createTestCsvFile($csvContent);

        // Dispatch job for user1
        $job = new ImportProductsFromCsvJob($user1->id, $filePath);
        $job->handle();

        // Assert all products belong to user1
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseMissing('products', ['user_id' => $user2->id]);

        Product::all()->each(function ($product) use ($user1) {
            $this->assertEquals($user1->id, $product->user_id);
        });
    }

    public function test_job_handles_mixed_valid_and_invalid_rows()
    {
        $user = User::factory()->create();

        // Create CSV with mixed valid and invalid data
        $csvContent = "sku,weight,weight_unit,name_ar,price,currency\nVALID001,100,g,منتج صالح,29.99,USD\nINVALID_SKU,,invalid_unit,,invalid_price,INVALID_CURRENCY\nVALID002,200,kg,منتج صالح آخر,39.99,SAR\n";
        $filePath = $this->createTestCsvFile($csvContent);

        // Dispatch the job
        $job = new ImportProductsFromCsvJob($user->id, $filePath);
        $job->handle();

        // Assert only valid products were created
        $this->assertDatabaseCount('products', 2);
        $this->assertDatabaseHas('products', ['sku' => 'VALID001']);
        $this->assertDatabaseHas('products', ['sku' => 'VALID002']);
        $this->assertDatabaseMissing('products', ['sku' => 'INVALID_SKU']);
    }

    public function test_job_validates_currency_and_unit_enums()
    {
        $user = User::factory()->create();

        // Create CSV with invalid enum values
        $csvContent = "sku,weight,weight_unit,name_ar,price,currency\nINVALID001,100,invalid_unit,منتج,29.99,INVALID_CURRENCY\n";
        $filePath = $this->createTestCsvFile($csvContent);

        // Dispatch the job
        $job = new ImportProductsFromCsvJob($user->id, $filePath);
        $job->handle();

        // Assert no products were created due to invalid enum values
        $this->assertDatabaseCount('products', 0);
    }

    public function test_job_creates_activity_log()
    {
        $user = User::factory()->create();

        // Create a valid CSV file
        $csvContent = $this->createValidCsvContent();
        $filePath = $this->createTestCsvFile($csvContent);

        // Dispatch the job
        $job = new ImportProductsFromCsvJob($user->id, $filePath);
        $job->handle();

        // Assert activity log was created
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Product::class,
        ]);
    }

    // Helper methods
    private function createValidCsvContent(): string
    {
        return "sku,name_ar,name_en,description_ar,description_en,price,currency,tax_rate,length,height,weight,dimensions_unit,weight_unit\n".
               "TEST001,منتج تجريبي 1,Test Product 1,وصف عربي,English description,29.99,USD,5,135.25,125.25,125.25,cm,kg\n".
               'TEST002,منتج تجريبي 2,Test Product 2,وصف عربي آخر,Another English description,49.99,SAR,10,125.25,125.25,125.25,cm,kg';
    }

    private function createTestCsvFile(string $content): string
    {
        $filename = 'test_import_'.uniqid().'.csv';
        $filePath = storage_path('app/imports/'.$filename);

        // Ensure directory exists
        $directory = dirname($filePath);
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        file_put_contents($filePath, $content);

        return $filePath;
    }

    protected function tearDown(): void
    {
        // Clean up test files
        $importsPath = storage_path('app/imports');
        if (is_dir($importsPath)) {
            $files = glob($importsPath.'/*.csv');
            foreach ($files as $file) {
                if (strpos(basename($file), 'test_import_') === 0) {
                    unlink($file);
                }
            }
        }

        parent::tearDown();
    }
}
