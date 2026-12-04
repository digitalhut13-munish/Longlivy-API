<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RecipeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $servings = (float) $this->servings;
        $servings = $servings > 0 ? $servings : 1.0;

        $items = $this->relationLoaded('items')
            ? $this->items
            : collect();

        $incomplete = [];

        if ($items->isNotEmpty()) {
            foreach (
                [
                    'calories',
                    'protein',
                    'carbohydrates',
                    'fat',
                    'fiber',
                    'sugar',
                    'salt',
                    'sodium',
                ] as $nutrient
            ) {
                if ($items->contains(fn ($item) => $item->{$nutrient} === null)) {
                    $incomplete[] = $nutrient;
                }
            }
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'notes' => $this->notes,
            'servings' => $this->servings,
            'total_weight_g' => $this->total_weight_g,
            'cooked_weight_g' => $this->cooked_weight_g,
            'totals' => [
                'calories' => $this->total_calories,
                'protein' => $this->total_protein,
                'carbohydrates' => $this->total_carbohydrates,
                'fat' => $this->total_fat,
                'fiber' => $this->total_fiber,
                'sugar' => $this->total_sugar,
                'salt' => $this->total_salt,
                'sodium' => $this->total_sodium,
                'incomplete' => $incomplete,
            ],
            'per_serving' => [
                'calories' => $this->perServing($this->total_calories, $servings),
                'protein' => $this->perServing($this->total_protein, $servings),
                'carbohydrates' => $this->perServing($this->total_carbohydrates, $servings),
                'fat' => $this->perServing($this->total_fat, $servings),
                'fiber' => $this->perServing($this->total_fiber, $servings),
                'sugar' => $this->perServing($this->total_sugar, $servings),
                'salt' => $this->perServing($this->total_salt, $servings),
                'sodium' => $this->perServing($this->total_sodium, $servings),
                'incomplete' => $incomplete,
            ],
            'items' => $this->relationLoaded('items')
                ? MealItemResource::collection($this->items)
                : null,
        ];
    }

    private function perServing(mixed $value, float $servings): ?float
    {
        if ($value === null) {
            return null;
        }

        return round((float) $value / $servings, 2);
    }
}
