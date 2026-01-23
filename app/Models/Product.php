<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\Unit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $user_id
 * @property string $sku
 * @property float|null $length
 * @property float|null $height
 * @property float|null $weight
 * @property string|null $length_height_unit
 * @property string|null $weight_unit
 * @property string $status
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read User $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ProductTranslation> $translations
 * @property-read ProductPrice $price
 */
class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'sku',
        'length',
        'height',
        'weight',
        'dimensions_unit',
        'weight_unit',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'dimensions_unit' => Unit::class,
            'weight_unit' => Unit::class,
        ];
    }

    public static function booted()
    {
        static::creating(function ($product) {
            $prefix = 'PROD';
            $skuNumber = str_pad((User::findOrFail($product->user_id)->products_count + 1), 3, '0', STR_PAD_LEFT);

            $product->sku = sprintf('%s-%s', $prefix, $skuNumber);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ProductTranslation::class);
    }

    public function price(): HasOne
    {
        return $this->hasOne(ProductPrice::class);
    }

    /**
     * @param  array<int, array<string, string>>  $translations
     * @return Collection<int, ProductTranslation>
     */
    public function createTranslations($translations): Collection
    {
        return $this->translations()->createMany($translations);
    }

    public function createPrice($priceAttributes): ProductPrice
    {
        return $this->price()->create($priceAttributes);
    }

    /**
     * @param  array<int, array<string, string>>  $translations
     * @return Collection<int, ProductTranslation>
     */
    public function updateTranslations($translations): Collection
    {
        $this->translations()->delete();

        return $this->translations()->createMany($translations);
    }

    public function updatePrice($priceAttributes): ProductPrice
    {
        $this->price()->delete();

        return $this->price()->create($priceAttributes);
    }
}
