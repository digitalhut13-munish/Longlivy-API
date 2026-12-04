<?php

namespace App\Http\Requests\Api\V1\Nutrition;

use App\Models\Food;
use Illuminate\Foundation\Http\FormRequest;

class UpdateRecipeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:191'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'servings' => ['sometimes', 'numeric', 'gt:0', 'max:100'],
            'cooked_weight_g' => ['nullable', 'numeric', 'min:0'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.food_id' => ['nullable', 'integer'],
            'items.*.food_unit_id' => ['nullable', 'integer'],
            'items.*.name' => ['required_without:items.*.food_id', 'string', 'max:191'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['nullable', 'in:'.implode(',', Food::units())],
            'items.*.calories' => ['nullable', 'numeric', 'min:0'],
            'items.*.protein' => ['nullable', 'numeric', 'min:0'],
            'items.*.carbohydrates' => ['nullable', 'numeric', 'min:0'],
            'items.*.fat' => ['nullable', 'numeric', 'min:0'],
            'items.*.fiber' => ['nullable', 'numeric', 'min:0'],
            'items.*.sugar' => ['nullable', 'numeric', 'min:0'],
            'items.*.salt' => ['nullable', 'numeric', 'min:0'],
            'items.*.saturated_fat' => ['nullable', 'numeric', 'min:0'],
            'items.*.sodium' => ['nullable', 'numeric', 'min:0'],
            'items.*.sodium_unit' => ['nullable', 'in:mg,g'],
        ];
    }
}
