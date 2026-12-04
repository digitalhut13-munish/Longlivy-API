<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FoodResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = $request->query('locale');
        $name = $this->name;

        if ($locale === 'en' && $this->name_en !== null) {
            $name = $this->name_en;
        } elseif ($locale === 'de' && $this->name_de !== null) {
            $name = $this->name_de;
        }

        return [
            'id' => $this->id,
            'name' => $name,
            'name_en' => $this->name_en,
            'name_de' => $this->name_de,
            'brand' => $this->brand,
            'category' => $this->category !== null
                ? [
                    'id' => $this->category->id,
                    'name' => $this->category->name,
                ]
                : null,
            'barcode' => $this->barcode,
            'base_unit' => $this->base_unit,
            'base_amount' => $this->base_amount,
            'nutrients' => [
                'calories' => $this->calories,
                'protein' => $this->protein,
                'carbohydrates' => $this->carbohydrates,
                'fat' => $this->fat,
                'fiber' => $this->fiber,
                'sugar' => $this->sugar,
                'salt' => $this->salt,
                'salt_derived' => $this->salt_derived,
                'saturated_fat' => $this->saturated_fat,
                'sodium' => $this->sodium,
                'sodium_unit' => $this->sodium_unit,
            ],
            'units' => $this->foodUnits->map(fn ($unit) => [
                'id' => $unit->id,
                'unit' => $unit->unit,
                'label' => $unit->label_en ?? $unit->unit,
                'label_en' => $unit->label_en,
                'label_de' => $unit->label_de,
                'grams' => $unit->grams,
                'milliliters' => $unit->milliliters,
                'is_default' => $unit->is_default,
            ])->values(),
            'grams_per_unit' => $this->grams_per_unit,
            'ml_per_unit' => $this->ml_per_unit,
            'serving_amount' => $this->serving_amount,
            'source' => $this->source,
            'attribution' => $this->attribution ?? null,
            'verified' => $this->verified,
            'is_custom' => $this->is_custom,
            'owned' => $this->user_id !== null,
        ];
    }
}
