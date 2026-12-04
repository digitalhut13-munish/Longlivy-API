<?php

namespace App\Http\Requests\Api\V1\Nutrition;

use App\Models\Food;
use App\Models\Meal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreMealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'meal_type' => ['required', 'string', 'in:'.implode(',', Meal::types())],
            'name' => ['nullable', 'string', 'max:191'],
            'logged_at' => ['nullable', 'date'],
            'date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.food_id' => ['nullable', 'integer'],
            'items.*.recipe_id' => ['nullable', 'integer'],
            'items.*.food_unit_id' => ['nullable', 'integer'],
            'items.*.servings' => ['nullable', 'numeric', 'gt:0', 'max:100'],
            'items.*.name' => ['required_without_all:items.*.food_id,items.*.recipe_id', 'string', 'max:191'],
            'items.*.quantity' => ['nullable', 'numeric', 'min:0.01'],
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach ((array) $this->input('items', []) as $index => $item) {
                if (($item['recipe_id'] ?? null) === null
                    && ($item['quantity'] ?? null) === null) {
                    $validator->errors()->add(
                        "items.{$index}.quantity",
                        'The quantity field is required.'
                    );
                }
            }
        });
    }
}
