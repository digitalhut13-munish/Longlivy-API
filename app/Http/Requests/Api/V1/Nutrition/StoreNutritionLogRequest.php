<?php

namespace App\Http\Requests\Api\V1\Nutrition;

use App\Models\Food;
use App\Models\Meal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreNutritionLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'food_id' => ['nullable', 'integer'],
            'recipe_id' => ['nullable', 'integer'],
            'food_unit_id' => ['nullable', 'integer'],
            'servings' => ['nullable', 'numeric', 'gt:0', 'max:100'],
            'name' => ['required_without_all:food_id,recipe_id', 'string', 'max:191'],
            'quantity' => ['nullable', 'numeric', 'min:0.01'],
            'unit' => ['nullable', 'in:'.implode(',', Food::units())],
            'meal_type' => ['required', 'string', 'in:'.implode(',', Meal::types())],
            'logged_at' => ['nullable', 'date'],
            'calories' => ['required_without_all:food_id,recipe_id', 'numeric', 'min:0'],
            'protein' => ['nullable', 'numeric', 'min:0'],
            'carbohydrates' => ['nullable', 'numeric', 'min:0'],
            'fat' => ['nullable', 'numeric', 'min:0'],
            'fiber' => ['nullable', 'numeric', 'min:0'],
            'sugar' => ['nullable', 'numeric', 'min:0'],
            'salt' => ['nullable', 'numeric', 'min:0'],
            'saturated_fat' => ['nullable', 'numeric', 'min:0'],
            'sodium' => ['nullable', 'numeric', 'min:0'],
            'sodium_unit' => ['nullable', 'in:mg,g'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('recipe_id') === null
                && $this->input('quantity') === null) {
                $validator->errors()->add(
                    'quantity',
                    'The quantity field is required.'
                );
            }
        });
    }
}
