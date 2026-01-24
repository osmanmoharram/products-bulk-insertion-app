<?php

namespace App\Http\Requests;

use App\Actions\GenerateSkuCode;
use App\Enums\Currency;
use App\Enums\Locale;
use App\Enums\Unit;
use App\Models\Product;
use App\Services\GenerateSku;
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
            'weight' => ['required', 'numeric', 'min:0'],
            'length' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'dimensions_unit' => ['nullable', Rule::in(Unit::forDimensions())],
            'weight_unit' => ['required', Rule::in(Unit::forWeight())],

            /** Product Translations */
            'translations' => ['required', 'array', 'min:1'],
            'translations.*.locale' => ['required', Rule::in(Locale::cases())],
            'translations.*.name' => ['required', 'string', 'max:255'],
            'translations.*.description' => ['nullable', 'string', 'max:5000'],

            /** Product Price */
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', Rule::in(Currency::cases())],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $translations = $this->input('translations');

            if (is_array($translations) && isset($translations[0])) {
                $firstTranslationLocale = $translations[0]['locale'] ?? null;

                if ($firstTranslationLocale !== Locale::AR->value) {
                    $validator->errors()->add('translations.0.locale', 'The first translation locale must be Arabic (ar).');
                }
            }
        });
    }

    /**
     * @return array<string, int|float|string>
     */
    public function productAttributes(): array
    {
        return $this->safe()
            ->merge(['user_id' => $this->user()->id])
            ->only([
                'user_id',
                'weight',
                'weight_unit',
                'length',
                'height',
                'dimensions_unit',
            ]);
    }

    /**
     * @return array<string, int|float|string>
     */
    public function translationsAttributes(): array
    {
        $translations = $this->safe()->only(['translations'])['translations'];
        
        return array_map(function ($translation) {
            $translation['name'] = \App\Actions\SanitizeInput::execute($translation['name']);
            if (isset($translation['description'])) {
                $translation['description'] = \App\Actions\SanitizeInput::execute($translation['description']);
            }
            return $translation;
        }, $translations);
    }

    /**
     * @return array<string, int|float|string>
     */
    public function priceAttributes(): array
    {
        return $this->safe()->only([
            'price',
            'currency',
            'tax_rate',
        ]);
    }
}
