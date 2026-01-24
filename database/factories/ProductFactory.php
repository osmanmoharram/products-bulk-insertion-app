<?php

namespace Database\Factories;

use App\Enums\ProductStatus;
use App\Enums\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * Indicates whether to create translations and prices automatically.
     */
    protected bool $withRelations = true;

    /**
     * Create a new factory instance without relations.
     */
    public static function new($attributes = []): static
    {
        $instance = parent::new($attributes);
        $instance->withRelations = false;

        return $instance;
    }

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'sku' => 'PROD-'.$this->faker->unique()->numberBetween(1000, 9999),
            'weight' => $this->faker->randomFloat(2, 0.1, 1000),
            'length' => $this->faker->randomFloat(2, 1, 200),
            'height' => $this->faker->randomFloat(2, 1, 200),
            'dimensions_unit' => $this->faker->randomElement(Unit::forDimensions()),
            'weight_unit' => $this->faker->randomElement(Unit::forWeight()),
            'status' => ProductStatus::PENDING,
        ];
    }

    /**
     * Configure the factory to create translations and prices.
     */
    public function configure(): static
    {
        return $this->afterCreating(function ($product) {
            if ($this->withRelations) {
                // Check if relations already exist to avoid duplication if manually created
                if ($product->translations()->count() === 0) {
                     // Create one AR and one EN translation
                    \App\Models\ProductTranslation::factory()->state(['locale' => 'en'])->create(['product_id' => $product->id]);
                    \App\Models\ProductTranslation::factory()->state(['locale' => 'ar'])->create(['product_id' => $product->id]);
                }
                
                if (! $product->price) {
                    \App\Models\ProductPrice::factory()->create(['product_id' => $product->id]);
                }
            }
        });
    }
}
