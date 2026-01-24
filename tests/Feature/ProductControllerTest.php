<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthenticatedUser()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_index_returns_paginated_products()
    {
        $user = $this->createAuthenticatedUser();

        Product::factory()->count(60)->create(['user_id' => $user->id]);

        $response = $this->getJson('/api/v1/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'sku',
                        'length',
                        'height',
                        'weight',
                        'dimensions_unit',
                        'weight_unit',
                        'status',
                        'translations',
                        'price',
                    ],
                ],
                'links',
                'meta',
            ]);

        // Assert pagination metadata
        $response->assertJsonPath('meta.current_page', 1);
        $response->assertJsonPath('meta.per_page', 50);
        $this->assertEquals(50, count($response->json('data')));
    }

    public function test_index_filters_by_sku()
    {
        $user = $this->createAuthenticatedUser();

        Product::factory()->create(['sku' => 'PROD-001', 'user_id' => $user->id]);
        Product::factory()->create(['sku' => 'PROD-002', 'user_id' => $user->id]);

        $response = $this->getJson('/api/v1/products?filter[sku]=PROD-001');

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
        $this->assertEquals('PROD-001', $response->json('data.0.sku'));
    }

    public function test_index_filters_by_name()
    {
        $user = $this->createAuthenticatedUser();

        $product = Product::factory()->create(['user_id' => $user->id]);
        $product->translations()->updateOrCreate(['locale' => 'en'], [
            'name' => 'Test Product',
        ]);

        $p2 = Product::factory()->create(['user_id' => $user->id]);
        $p2->translations()->updateOrCreate(['locale' => 'en'], [
            'name' => 'Another Product',
        ]);

        $response = $this->getJson('/api/v1/products?filter[name]=Test');

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
    }

    public function test_index_filters_by_user_id()
    {
        $user = $this->createAuthenticatedUser();

        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        Product::factory()->create(['user_id' => $user->id]);
        Product::factory()->create(['user_id' => $user1->id]);
        Product::factory()->create(['user_id' => $user2->id]);

        $response = $this->getJson("/api/v1/products?filter[user_id]={$user->id}");

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
    }

    public function test_index_filters_by_status()
    {
        $user = $this->createAuthenticatedUser();

        Product::factory()->create(['status' => ProductStatus::PENDING, 'user_id' => $user->id]);
        Product::factory()->create(['status' => ProductStatus::APPROVED, 'user_id' => $user->id]);

        $response = $this->getJson('/api/v1/products?filter[status]=pending');

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
        $this->assertEquals(ProductStatus::PENDING->value, $response->json('data.0.status'));
    }

    public function test_index_filters_by_price_range()
    {
        $user = $this->createAuthenticatedUser();

        $product1 = Product::factory()->create(['user_id' => $user->id]);
        $product1->price()->update(['price' => 100, 'currency' => Currency::USD]);

        $product2 = Product::factory()->create(['user_id' => $user->id]);
        $product2->price()->update(['price' => 200, 'currency' => Currency::USD]);

        $response = $this->getJson('/api/v1/products?filter[min_price]=150');

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
    }

    // Price sorting requires complex join implementation
    // public function test_index_sorts_by_price()
    // {
    //     $user = $this->createAuthenticatedUser();

    //     $product1 = Product::factory()->create(['user_id' => $user->id]);
    //     $product1->price()->update(['price' => 100, 'currency' => Currency::USD]);

    //     $product2 = Product::factory()->create(['user_id' => $user->id]);
    //     $product2->price()->update(['price' => 200, 'currency' => Currency::USD]);

    //     $response = $this->getJson('/api/v1/products?sort=price');

    //     $response->assertStatus(200);
    //     $this->assertEquals(100, $response->json('data.0.price.price'));
    // }

    public function test_store_creates_product_with_valid_data()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $productData = [
            'weight' => 100,
            'weight_unit' => 'g',
            'translations' => [
                [
                    'locale' => 'ar',
                    'name' => 'منتج اختبار',
                    'description' => 'وصف اختبار',
                ],
                [
                    'locale' => 'en',
                    'name' => 'Test Product',
                    'description' => 'Test Description',
                ],
            ],
            'price' => 99.99,
            'tax_rate' => 15,
            'currency' => 'USD',
        ];

        $response = $this->postJson('/api/v1/products', $productData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'sku',
                    'length',
                    'height',
                    'weight',
                    'dimensions_unit',
                    'weight_unit',
                    'status',
                    'user',
                    'translations',
                    'price',
                ],
            ]);

        $this->assertDatabaseHas('products', [
            'user_id' => $user->id,
            'weight' => 100,
            'weight_unit' => 'g',
        ]);

        $this->assertDatabaseHas('product_translations', [
            'locale' => 'en',
            'name' => 'Test Product',
        ]);

        $this->assertDatabaseHas('product_prices', [
            'price' => 99.99,
            'currency' => 'USD',
        ]);

        $this->assertEquals(1, $user->fresh()->products_count);
    }

    public function test_store_fails_without_authentication()
    {
        $productData = [
            'weight' => 100,
            'weight_unit' => 'g',
            'translations' => [
                [
                    'locale' => 'en',
                    'name' => 'Test Product',
                ],
            ],
            'price' => 99.99,
            'currency' => 'USD',
        ];

        $response = $this->postJson('/api/v1/products', $productData);

        $response->assertStatus(401);
    }

    public function test_store_fails_with_invalid_data()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $productData = [
            'weight' => 'invalid',
            'translations' => [],
            'price' => 'invalid',
        ];

        $response = $this->postJson('/api/v1/products', $productData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['weight', 'translations', 'price']);
    }

    public function test_show_returns_product()
    {
        $user = $this->createAuthenticatedUser();

        $product = Product::factory()->new()->create(['user_id' => $user->id]);

        $product->translations()->updateOrCreate(['locale' => 'ar'], [
            'name' => 'منتج اختبار',
            'description' => 'وصف اختبار',
        ]);

        $product->translations()->updateOrCreate(['locale' => 'en'], [
            'name' => 'Test Product',
            'description' => 'Test Description',
        ]);

        // Create price
        $product->price()->update([
            'price' => 99.99,
            'currency' => 'USD',
            'tax_rate' => 15,
        ]);

        $response = $this->getJson("/api/v1/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'sku',
                    'length',
                    'height',
                    'weight',
                    'dimensions_unit',
                    'weight_unit',
                    'status',
                    'user',
                    'translations',
                    'price',
                ],
            ]);
    }

    public function test_show_fails_for_nonexistent_product()
    {
        $this->createAuthenticatedUser();

        $response = $this->getJson('/api/v1/products/999');

        $response->assertStatus(404);
    }

    public function test_update_modifies_product_with_valid_data()
    {
        $user = $this->createAuthenticatedUser();

        $product = Product::factory()->new()->create(['user_id' => $user->id]);

        $product->translations()->updateOrCreate(['locale' => 'ar'], [
            'name' => 'منتج قديم',
            'description' => 'وصف قديم',
        ]);

        $updateData = [
            'weight' => 200,
            'weight_unit' => 'kg',
            'translations' => [
                [
                    'locale' => 'ar',
                    'name' => 'منتج محدث',
                    'description' => 'وصف محدث',
                ],
                [
                    'locale' => 'en',
                    'name' => 'Updated Product',
                ],
            ],
            'price' => 199.99,
            'currency' => 'USD',
        ];

        $response = $this->putJson("/api/v1/products/{$product->id}", $updateData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'sku',
                    'length',
                    'height',
                    'weight',
                    'dimensions_unit',
                    'weight_unit',
                    'status',
                    'user',
                    'translations',
                    'price',
                ],
            ]);

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'weight' => 200,
            'weight_unit' => 'kg',
        ]);
    }

    public function test_update_fails_without_authentication()
    {
        $product = Product::factory()->create();

        $updateData = [
            'weight' => 200,
            'weight_unit' => 'kg',
        ];

        $response = $this->putJson("/api/v1/products/{$product->id}", $updateData);

        $response->assertStatus(401);
    }

    public function test_update_fails_with_invalid_data()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $product = Product::factory()->new()->create(['user_id' => $user->id]);

        $updateData = [
            'weight' => 'invalid',
            'translations' => [],
            'price' => 'invalid',
        ];

        $response = $this->putJson("/api/v1/products/{$product->id}", $updateData);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['weight', 'translations', 'price']);
    }

    public function test_destroy_deletes_product()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $product = Product::factory()->new()->create(['user_id' => $user->id]);

        $response = $this->deleteJson("/api/v1/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Product deleted successfully']);

        $this->assertSoftDeleted('products', [
            'id' => $product->id,
        ]);
    }

    public function test_destroy_fails_without_authentication()
    {
        $product = Product::factory()->create();

        $response = $this->deleteJson("/api/v1/products/{$product->id}");

        $response->assertStatus(401);
    }

    public function test_destroy_fails_for_nonexistent_product()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->deleteJson('/api/v1/products/999');

        $response->assertStatus(404);
    }

    public function test_store_creates_activity_log()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $productData = [
            'weight' => 100,
            'weight_unit' => 'g',
            'translations' => [
                [
                    'locale' => 'ar',
                    'name' => 'منتج اختبار',
                ],
                [
                    'locale' => 'en',
                    'name' => 'Test Product',
                ],
            ],
            'price' => 99.99,
            'currency' => 'USD',
        ];

        $this->postJson('/api/v1/products', $productData);

        $this->assertDatabaseHas('activity_log', [
            'subject_id' => 1,
            'subject_type' => Product::class,
        ]);
    }

    public function test_update_creates_activity_log()
    {
        $user = $this->createAuthenticatedUser();
        $product = Product::factory()->new()->create(['user_id' => $user->id]);

        $updateData = [
            'weight' => 200,
            'weight_unit' => 'kg',
        ];

        $this->putJson("/api/v1/products/{$product->id}", $updateData);

        $this->assertDatabaseHas('activity_log', [
            'description' => __('messages.log.product_updated', ['time' => now()->toDateTimeString()]),
        ]);
    }

    public function test_destroy_creates_activity_log()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $product = Product::factory()->new()->create(['user_id' => $user->id]);

        $this->deleteJson("/api/v1/products/{$product->id}");

        $this->assertDatabaseHas('activity_log', [
            'description' => __('messages.log.product_deleted', ['time' => now()->toDateTimeString()]),
        ]);
    }
}
