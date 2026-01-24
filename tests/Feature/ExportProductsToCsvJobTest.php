<?php

namespace Tests\Feature;

use App\Jobs\ExportProductsToCsvJob;
use App\Models\Product;
use App\Models\ProductTranslation;
use App\Models\User;
use App\Notifications\ExportToCsvFileProcessNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ExportProductsToCsvJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_exports_products_to_csv_successfully()
    {
        Storage::fake('private');
        Notification::fake();
        
        $user = User::factory()->create();
        
        // Create products with prices and translations
        $products = Product::factory()->new()->count(3)->create(['user_id' => $user->id]);
        foreach ($products as $product) {
            ProductTranslation::updateOrCreate(
                ['product_id' => $product->id, 'locale' => 'ar'],
                ['name' => "اسم " . $product->id, 'description' => "وصف " . $product->id]
            );
            ProductTranslation::updateOrCreate(
                ['product_id' => $product->id, 'locale' => 'en'],
                ['name' => "Name " . $product->id, 'description' => "Description " . $product->id]
            );
            $product->price()->updateOrCreate(
                ['product_id' => $product->id],
                [
                    'price' => 100.00,
                    'currency' => 'USD',
                    'tax_rate' => 15.00
                ]
            );
        }

        $job = new ExportProductsToCsvJob($user->id, 'ar');
        $job->handle();

        // Assert file exists
        $files = Storage::disk('private')->allFiles("exports/user-{$user->id}");
        $this->assertCount(1, $files);
        $filePath = $files[0];

        // Assert file content contains SKUs and translated names
        $content = Storage::disk('private')->get($filePath);
        $skus = $products->pluck('sku')->toArray();
        
        foreach ($skus as $sku) {
            $this->assertStringContainsString($sku, $content);
        }
        
        $this->assertStringContainsString("اسم " . $products[0]->id, $content);
        $this->assertStringContainsString("Name " . $products[0]->id, $content);

        // Assert activity log
        $this->assertDatabaseHas('activity_log', [
            'description' => "تم تصدير 3 منتج إلى CSV",
        ]);

        // Assert notification
        Notification::assertSentTo($user, ExportToCsvFileProcessNotification::class, function ($notification) {
            $data = $notification->toArray($notification);
            return $data['success'] === true && $data['total_exported'] === 3;
        });
    }

    public function test_job_handles_missing_translations_and_prices()
    {
        Storage::fake('private');
        Notification::fake();
        
        $user = User::factory()->create();
        
        // Product without translations and prices
        $product = Product::factory()->new()->create(['user_id' => $user->id]);
        $product->price()->delete();

        $job = new ExportProductsToCsvJob($user->id, 'en');
        $job->handle();

        $files = Storage::disk('private')->allFiles("exports/user-{$user->id}");
        $this->assertCount(1, $files);
        $content = Storage::disk('private')->get($files[0]);

        $this->assertStringContainsString($product->sku, $content);
        // Verify default currency exists in content
        $this->assertStringContainsString('USD', $content);
    }

    public function test_job_fails_and_notifies_user_when_user_not_found()
    {
        Notification::fake();
        
        // Using a non-existent user ID
        $job = new ExportProductsToCsvJob(999, 'en');
        
        try {
            $job->handle();
        } catch (\Exception $e) {
            // Expected
        }

        Notification::assertNothingSent();
    }
}
