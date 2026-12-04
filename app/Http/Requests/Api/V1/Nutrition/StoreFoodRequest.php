<?php

namespace App\Http\Requests\Api\V1\Nutrition;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreFoodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'name_en' => ['nullable', 'string', 'max:191'],
            'name_de' => ['nullable', 'string', 'max:191'],
            'brand' => ['nullable', 'string', 'max:191'],
            'category_id' => ['nullable', 'integer', 'exists:food_categories,id'],
            'barcode' => ['nullable', 'string', 'max:64'],
            'base_unit' => ['nullable', 'in:g,ml'],
            'base_amount' => ['nullable', 'numeric', 'min:0.01'],
            'calories' => ['required', 'numeric', 'min:0'],
            'protein' => ['nullable', 'numeric', 'min:0'],
            'carbohydrates' => ['nullable', 'numeric', 'min:0'],
            'fat' => ['nullable', 'numeric', 'min:0'],
            'fiber' => ['nullable', 'numeric', 'min:0'],
            'sugar' => ['nullable', 'numeric', 'min:0'],
            'salt' => ['nullable', 'numeric', 'min:0'],
            'salt_derived' => ['nullable', 'boolean'],
            'saturated_fat' => ['nullable', 'numeric', 'min:0'],
            'sodium' => ['nullable', 'numeric', 'min:0'],
            'sodium_unit' => ['nullable', 'in:mg,g'],
            'grams_per_unit' => ['nullable', 'numeric', 'min:0'],
            'ml_per_unit' => ['nullable', 'numeric', 'min:0'],
            'serving_amount' => ['nullable', 'numeric', 'min:0'],
            'source' => ['nullable', 'in:manual,barcode_database,user_recipe,ai_estimated'],
            'units' => ['nullable', 'array'],
            'units.*.unit' => ['required', 'string', 'max:20'],
            'units.*.label_en' => ['nullable', 'string', 'max:100'],
            'units.*.label_de' => ['nullable', 'string', 'max:100'],
            'units.*.grams' => ['nullable', 'numeric', 'gt:0'],
            'units.*.milliliters' => ['nullable', 'numeric', 'gt:0'],
            'units.*.is_default' => ['nullable', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $this->validateUnits($validator);
    }

    private function validateUnits(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach ((array) $this->input('units', []) as $index => $unit) {
                $grams = $unit['grams'] ?? null;
                $milliliters = $unit['milliliters'] ?? null;

                if (($grams === null) === ($milliliters === null)) {
                    $validator->errors()->add(
                        "units.{$index}.grams",
                        'Each food unit must define exactly one of grams '
                        .'or milliliters.'
                    );
                }
            }
        });
    }
}
