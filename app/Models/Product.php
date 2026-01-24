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
            'length' => 'float',
            'height' => 'float',
            'weight' => 'float',
            'status' => ProductStatus::class,
            'dimensions_unit' => Unit::class,
            'weight_unit' => Unit::class,
        ];
    }

    public static function booted()
    {
        static::creating(function ($product) {
            // Only generate SKU if none is provided
            if (empty($product->sku)) {
                $prefix = 'PROD';
                $skuNumber = str_pad((User::findOrFail($product->user_id)->products_count + 1), 3, '0', STR_PAD_LEFT);

                $product->sku = sprintf('%s-%s', $prefix, $skuNumber);
            }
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

    public function createTranslations($translations): \Illuminate\Database\Eloquent\Collection
    {
        $createdTranslations = new Collection();

        foreach ($translations as $translation) {
            $createdTranslations->push(
                ProductTranslation::create(array_merge($translation, ['product_id' => $this->id]))
            );
        }

        return $createdTranslations;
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
        $updatedTranslations = new Collection();

        foreach ($translations as $translation) {
            $updatedTranslation = $this->translations()->withTrashed()->updateOrCreate(
                ['locale' => $translation['locale']], // Match on locale
                [
                    'name' => $translation['name'],
                    'description' => $translation['description'] ?? null,
                    'deleted_at' => null, // Restore if soft-deleted
                ]
            );
            $updatedTranslations->push($updatedTranslation);
        }

        return $updatedTranslations;
    }

    public function updatePrice($priceAttributes): ProductPrice
    {
        $this->price()->delete();

        return $this->price()->create($priceAttributes);
    }

    // Query Builder Scopes for range filters
    public function scopePriceMin($query, $value)
    {
        return $query->whereHas('price', function ($q) use ($value) {
            $q->where('price', '>=', $value);
        });
    }

    public function scopePriceMax($query, $value)
    {
        return $query->whereHas('price', function ($q) use ($value) {
            $q->where('price', '<=', $value);
        });
    }

    public function scopeWeightMin($query, $value)
    {
        return $query->where('weight', '>=', $value);
    }

    public function scopeWeightMax($query, $value)
    {
        return $query->where('weight', '<=', $value);
    }

    public function scopeLengthMin($query, $value)
    {
        return $query->where('length', '>=', $value);
    }

    public function scopeLengthMax($query, $value)
    {
        return $query->where('length', '<=', $value);
    }

    public function scopeHeightMin($query, $value)
    {
        return $query->where('height', '>=', $value);
    }

    public function scopeHeightMax($query, $value)
    {
        return $query->where('height', '<=', $value);
    }
}
