<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read \App\Models\Product $resource
 */
class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'sku' => $this->resource->sku,
            'length' => $this->resource->length,
            'height' => $this->resource->height,
            'weight' => $this->resource->weight,
            'dimensions_unit' => $this->resource->dimensions_unit,
            'weight_unit' => $this->resource->weight_unit,
            'status' => $this->resource->status,
            'user' => $this->whenLoaded('user', fn () => [
                'name' => $this->resource->user->name,
                'slug' => $this->resource->user->slug,
                'products_count' => $this->resource->user->products_count,
            ]) ?? [],
            'translations' => $this->whenLoaded('translations', fn () => $this->resource->translations) ?? [],
            'price' => $this->whenLoaded('price', fn () => $this->resource->price) ?? [],
        ];
    }
}
