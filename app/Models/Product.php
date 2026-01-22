<?php

namespace App\Models;

use App\Enums\LengthHeightUnit;
use App\Enums\ProductStatus;
use App\Enums\WeightUnit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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
 * @property-read User $user
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ProductTranslation> $translations
 * @property-read ProductPrice $price
 */
class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'sku',
        'length',
        'height',
        'weight',
        'length_height_unit',
        'weight_unit',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'length_height_unit' => LengthHeightUnit::class,
            'weight_unit' => WeightUnit::class,
        ];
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
}
