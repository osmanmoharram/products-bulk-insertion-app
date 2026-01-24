<?php

namespace Tests\Feature;

use App\Jobs\ImportProductsFromCsvJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductImportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_dispatches_job_with_valid_csv()
    {
        Queue::fake();
        Storage::fake('private');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $header = "sku,weight,weight_unit,name_ar,price,currency\n";
        $row = "PROD-001,1.5,kg,Test Name,100,USD";
        $file = UploadedFile::fake()->createWithContent('products.csv', $header . $row);

        $response = $this->postJson('/api/v1/products/import', [
            'import_file' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'message' => __('messages.product_import_in_progress'),
                'job_dispatched' => true,
            ]);

        Queue::assertPushed(ImportProductsFromCsvJob::class, function ($job) use ($user) {
            return $job->userId === $user->id;
        });
    }

    public function test_import_fails_with_invalid_template_headers()
    {
        Queue::fake();
        Storage::fake('private');
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Missing 'price' header
        $header = "sku,weight,weight_unit,name_ar,currency\n";
        $file = UploadedFile::fake()->createWithContent('invalid.csv', $header);

        $response = $this->postJson('/api/v1/products/import', [
            'import_file' => $file,
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'message' => __('messages.product_import_failed.invalid_file_template'),
            ]);

        Queue::assertNotPushed(ImportProductsFromCsvJob::class);
    }

    public function test_import_fails_without_authentication()
    {
        $response = $this->postJson('/api/v1/products/import', [
            'import_file' => UploadedFile::fake()->create('test.csv'),
        ]);

        $response->assertStatus(401);
    }

    public function test_import_fails_with_invalid_file_type()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $file = UploadedFile::fake()->create('test.pdf');

        $response = $this->postJson('/api/v1/products/import', [
            'import_file' => $file,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['import_file']);
    }

    public function test_template_download_succeeds_when_file_exists()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $path = storage_path('app/public/products/template.csv');
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }
        file_put_contents($path, "sku,weight,weight_unit,name_ar,price,currency");

        $response = $this->getJson('/api/v1/products/import/template');

        $response->assertStatus(200);
        $this->assertEquals('attachment; filename=products-template.csv', $response->headers->get('Content-Disposition'));
        
        // Cleanup
        unlink($path);
    }

    public function test_template_download_fails_when_file_missing()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Ensure file doesn't exist
        $path = storage_path('app/public/products/template.csv');
        if (file_exists($path)) {
            unlink($path);
        }

        $response = $this->getJson('/api/v1/products/import/template');

        $response->assertStatus(404)
            ->assertJson([
                'message' => __('messages.product_import_template_not_found'),
            ]);
    }
}
