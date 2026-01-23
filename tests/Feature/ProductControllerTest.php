<?php

namespace Tests\Feature;

use App\Enums\Currency;
use App\Enums\ProductStatus;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductTranslation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_paginated_products()
    {
        Product::factory()->count(60)->create();

        $response = $this->getJson('/api/v1/products');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'sku',
                        'user_id',
                        'status',
                        'weight',
                        'length',
                        'height',
                        'dimensions_unit',
                        'weight_unit',
                        'created_at',
                        'updated_at',
                        'user',
                        'translations',
                        'price',
                    ],
                ],
                'links',
                'meta',
            ]);

        $this->assertEquals(50, count($response->json('data')));
    }

    public function test_index_filters_by_sku()
    {
        Product::factory()->create(['sku' => 'PROD-001']);
        Product::factory()->create(['sku' => 'PROD-002']);

        $response = $this->getJson('/api/v1/products?filter[sku]=PROD-001');

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
        $this->assertEquals('PROD-001', $response->json('data.0.sku'));
    }

    public function test_index_filters_by_name()
    {
        $product = Product::factory()->create();
        $product->translations()->create([
            'locale' => 'en',
            'name' => 'Test Product',
        ]);

        Product::factory()->create()->translations()->create([
            'locale' => 'en',
            'name' => 'Another Product',
        ]);

        $response = $this->getJson('/api/v1/products?filter[name]=Test');

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
    }

    public function test_index_filters_by_user_id()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        Product::factory()->create(['user_id' => $user1->id]);
        Product::factory()->create(['user_id' => $user2->id]);

        $response = $this->getJson("/api/v1/products?filter[user_id]={$user1->id}");

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
        $this->assertEquals($user1->id, $response->json('data.0.user_id'));
    }

    public function test_index_filters_by_status()
    {
        Product::factory()->create(['status' => ProductStatus::PENDING]);
        Product::factory()->create(['status' => ProductStatus::APPROVED]);

        $response = $this->getJson('/api/v1/products?filter[status]=pending');

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
        $this->assertEquals(ProductStatus::PENDING->value, $response->json('data.0.status'));
    }

    public function test_index_filters_by_price_range()
    {
        $product1 = Product::factory()->create();
        $product1->price()->create(['price' => 100, 'currency' => Currency::USD]);

        $product2 = Product::factory()->create();
        $product2->price()->create(['price' => 200, 'currency' => Currency::USD]);

        $response = $this->getJson('/api/v1/products?filter[min_price]=150');

        $response->assertStatus(200);
        $this->assertEquals(1, count($response->json('data')));
    }

    public function test_index_sorts_by_price()
    {
        $product1 = Product::factory()->create();
        $product1->price()->create(['price' => 100, 'currency' => Currency::USD]);

        $product2 = Product::factory()->create();
        $product2->price()->create(['price' => 200, 'currency' => Currency::USD]);

        $response = $this->getJson('/api/v1/products?sort=price');

        $response->assertStatus(200);
        $this->assertEquals(100, $response->json('data.0.price.price'));
    }

    public function test_store_creates_product_with_valid_data()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $productData = [
            'weight' => 100,
            'weight_unit' => 'g',
            'translations' => [
                [
                    'locale' => 'en',
                    'name' => 'Test Product',
                    'description' => 'Test Description',
                ],
                [
                    'locale' => 'ar',
                    'name' => 'منتج اختبار',
                    'description' => 'وصف اختبار',
                ],
            ],
            'price' => 99.99,
            'tax_rate' => 15,
            'currency' => 'USD',
        ];

        $response = $this->postJson('/api/v1/products', $productData);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id',
                'sku',
                'user_id',
                'status',
                'weight',
                'dimensions_unit',
                'weight_unit',
                'created_at',
                'updated_at',
                'user',
                'translations',
                'price',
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
        $product = Product::factory()
            ->has(ProductTranslation::factory()->count(2))
            ->has(ProductPrice::factory())
            ->create();

        $response = $this->getJson("/api/v1/products/{$product->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'id',
                'sku',
                'user_id',
                'status',
                'weight',
                'dimensions_unit',
                'weight_unit',
                'created_at',
                'updated_at',
                'user',
                'translations',
                'price',
            ])
            ->assertJson(['id' => $product->id]);
    }

    public function test_show_fails_for_nonexistent_product()
    {
        $response = $this->getJson('/api/v1/products/999');

        $response->assertStatus(404);
    }

    public function test_update_modifies_product_with_valid_data()
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $updateData = [
            'weight' => 200,
            'weight_unit' => 'kg',
            'translations' => [
                [
                    'locale' => 'en',
                    'name' => 'Updated Product',
                ],
            ],
            'price' => 199.99,
            'currency' => 'EUR',
        ];

        $response = $this->putJson("/api/v1/products/{$product->id}", $updateData);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'id',
                'sku',
                'user_id',
                'status',
                'weight',
                'dimensions_unit',
                'weight_unit',
                'created_at',
                'updated_at',
                'user',
                'translations',
                'price',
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
        $product = Product::factory()->create();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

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
        $product = Product::factory()->create();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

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
                    'locale' => 'en',
                    'name' => 'Test Product',
                ],
            ],
            'price' => 99.99,
            'currency' => 'USD',
        ];

        $this->postJson('/api/v1/products', $productData);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Product::class,
        ]);
    }

    public function test_update_creates_activity_log()
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $updateData = [
            'weight' => 200,
            'weight_unit' => 'kg',
        ];

        $this->putJson("/api/v1/products/{$product->id}", $updateData);

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Product::class,
            'subject_id' => $product->id,
        ]);
    }

    public function test_destroy_creates_activity_log()
    {
        $product = Product::factory()->create();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/products/{$product->id}");

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Product::class,
            'subject_id' => $product->id,
        ]);
    }
}
