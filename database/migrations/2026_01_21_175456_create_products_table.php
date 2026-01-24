<?php

use App\Enums\ProductStatus;
use App\Enums\Unit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('sku');
            $table->decimal('length', 10, 2)->nullable();
            $table->decimal('height', 10, 2)->nullable();
            $table->decimal('weight', 10, 2);
            $table->enum('dimensions_unit', Unit::forDimensions())->nullable();
            $table->enum('weight_unit', Unit::forWeight());
            $table->enum('status', ProductStatus::cases())->default(ProductStatus::PENDING);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['user_id', 'sku']);
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
