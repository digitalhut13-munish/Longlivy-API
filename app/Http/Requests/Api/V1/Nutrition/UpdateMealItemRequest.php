<?php

namespace App\Http\Requests\Api\V1\Nutrition;

use App\Models\Food;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateMealItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'food_id' => ['sometimes', 'nullable', 'integer'],
            'recipe_id' => ['sometimes', 'nullable', 'integer'],
            'food_unit_id' => ['sometimes', 'nullable', 'integer'],
            'servings' => ['sometimes', 'numeric', 'gt:0', 'max:100'],
            'name' => ['sometimes', 'string', 'max:191'],
            'quantity' => ['sometimes', 'numeric', 'min:0.01'],
            'unit' => ['sometimes', 'in:'.implode(',', Food::units())],
            'calories' => ['sometimes', 'numeric', 'min:0'],
            'protein' => ['sometimes', 'numeric', 'min:0'],
            'carbohydrates' => ['sometimes', 'numeric', 'min:0'],
            'fat' => ['sometimes', 'numeric', 'min:0'],
            'fiber' => ['sometimes', 'numeric', 'min:0'],
            'sugar' => ['sometimes', 'numeric', 'min:0'],
            'salt' => ['sometimes', 'numeric', 'min:0'],
            'saturated_fat' => ['sometimes', 'numeric', 'min:0'],
            'sodium' => ['sometimes', 'numeric', 'min:0'],
            'sodium_unit' => ['sometimes', 'in:mg,g'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->has('food_id')
                && $this->input('food_id') !== null
                && ! $this->has('quantity')) {
                $validator->errors()->add(
                    'quantity',
                    'The quantity field is required when the food '
                    .'reference changes.'
                );
            }

            if ($this->has('recipe_id')
                && $this->input('recipe_id') !== null
                && ! $this->has('servings')
                && ! $this->has('quantity')) {
                $validator->errors()->add(
                    'servings',
                    'The servings field is required when the recipe '
                    .'reference changes.'
                );
            }
        });
    }
}
