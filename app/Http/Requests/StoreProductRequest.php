<?php

namespace App\Http\Requests;

use App\Enums\LengthHeightUnit;
use App\Enums\WeightUnit;
use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            /** Product */
            'sku' => ['required', 'string', 'max:100', Rule::unique(Product::class, 'sku')],
            'length' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'weight' => ['required', 'numeric', 'min:0'],
            'length_height_unit' => ['nullable', Rule::in(LengthHeightUnit::cases())],
            'weight_unit' => ['required', Rule::in(WeightUnit::cases())],

            /** Product Translations */
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', 'string', 'max:10'],
            'translations.*.name' => ['required', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string', 'max:1000'],

            /** Product Price */
            'price' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:1'],
            'currency' => ['required', 'string', 'max:3'],
        ];
    }
}
