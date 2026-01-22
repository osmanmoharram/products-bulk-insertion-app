<?php

use App\Enums\WeightUnit;
use App\Enums\ProductStatus;
use App\Enums\LengthHeightUnit;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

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
            $table->string('sku')->unique();
            $table->decimal('length', 10, 2)->nullable();
            $table->decimal('height', 10, 2)->nullable();
            $table->decimal('weight', 10, 2);
            $table->enum('length_height_unit', LengthHeightUnit::cases());
            $table->enum('weight_unit', WeightUnit::cases());
            $table->enum('status', ProductStatus::cases())->default(ProductStatus::PENDING);
            $table->timestamps();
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
