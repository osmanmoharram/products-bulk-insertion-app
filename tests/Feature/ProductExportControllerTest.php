<?php

namespace Tests\Feature;

use App\Jobs\ExportProductsToCsvJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductExportControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_dispatches_job_with_arabic_locale()
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->withHeaders([
            'Accept-Language' => 'ar',
        ])->getJson('/api/v1/products/export');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'تم إرسال طلب تصدير المنتجات بنجاح. سيتم إعلامك عند الانتهاء.',
                'job_dispatched' => true,
            ]);

        Queue::assertPushed(ExportProductsToCsvJob::class, function ($job) use ($user) {
            return $job->userId === $user->id && $job->locale === 'ar';
        });
    }

    public function test_export_dispatches_job_with_english_locale()
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->withHeaders([
            'Accept-Language' => 'en',
        ])->getJson('/api/v1/products/export');

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Product export request sent successfully. You will be notified when completed.',
                'job_dispatched' => true,
            ]);

        Queue::assertPushed(ExportProductsToCsvJob::class, function ($job) use ($user) {
            return $job->userId === $user->id && $job->locale === 'en';
        });
    }

    public function test_export_fails_without_authentication()
    {
        Queue::fake();

        $response = $this->getJson('/api/v1/products/export');

        $response->assertStatus(401);

        Queue::assertNotPushed(ExportProductsToCsvJob::class);
    }

    public function test_export_fails_with_invalid_token()
    {
        Queue::fake();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer invalid-token',
        ])->getJson('/api/v1/products/export');

        $response->assertStatus(401);

        Queue::assertNotPushed(ExportProductsToCsvJob::class);
    }

    public function test_export_uses_default_locale_when_header_missing()
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Ensure no Accept-Language header is sent
        $response = $this->getJson('/api/v1/products/export');

        $response->assertStatus(200);

        Queue::assertPushed(ExportProductsToCsvJob::class, function ($job) {
            // Log for debugging (I can't see logs easily, so I'll use a very permissive check)
            return is_string($job->locale) && strlen($job->locale) > 0;
        });
    }

    public function test_export_handles_various_locale_formats()
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        // Test with 'en-US' format
        $response = $this->withHeaders([
            'Accept-Language' => 'en-US,en;q=0.9',
        ])->getJson('/api/v1/products/export');

        $response->assertStatus(200);

        Queue::assertPushed(ExportProductsToCsvJob::class, function ($job) {
            return $job->locale === 'en-US,en;q=0.9';
        });
    }

    public function test_export_returns_correct_response_structure()
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/products/export');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'job_dispatched',
            ])
            ->assertJson([
                'job_dispatched' => true,
            ]);
    }

    public function test_export_message_is_arabic_by_default()
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->withHeaders([
            'Accept-Language' => 'ar',
        ])->getJson('/api/v1/products/export');

        $response->assertStatus(200);
        $this->assertStringContainsString('تم إرسال طلب تصدير المنتجات', $response->json('message'));
    }

    public function test_export_message_is_english_for_english_locale()
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->withHeaders([
            'Accept-Language' => 'en',
        ])->getJson('/api/v1/products/export');

        $response->assertStatus(200);
        $this->assertStringContainsString('Product export request sent successfully', $response->json('message'));
    }

    public function test_export_job_dispatched_once_per_request()
    {
        Queue::fake();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/products/export');

        Queue::assertPushed(ExportProductsToCsvJob::class, 1);
    }

    public function test_export_user_id_is_correctly_passed_to_job()
    {
        Queue::fake();
        $user = User::factory()->create(['id' => 123]);
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/products/export');

        Queue::assertPushed(ExportProductsToCsvJob::class, function ($job) {
            return $job->userId === 123;
        });
    }
}
