<?php

namespace App\Services\Nutrition;

use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class RecipeService
{
    public function __construct(
        private readonly FoodService $foodService,
        private readonly NutritionCalculator $calculator
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getUserRecipes(
        User $user,
        array $filters = []
    ): LengthAwarePaginator {
        return $user->recipes()
            ->with('items')
            ->orderByDesc('created_at')
            ->paginate((int) ($filters['per_page'] ?? 50))
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Recipe
    {
        $recipe = new Recipe([
            'user_id' => $user->id,
            'name' => $data['name'],
            'notes' => $data['notes'] ?? null,
            'servings' => $data['servings'] ?? 1,
            'cooked_weight_g' => $data['cooked_weight_g'] ?? null,
        ]);

        $recipe->save();

        $this->syncItems($recipe, $data['items'] ?? []);

        return $recipe->fresh(['items']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Recipe $recipe, array $data): Recipe
    {
        $recipe->fill([
            'name' => $data['name'] ?? $recipe->name,
            'notes' => $data['notes'] ?? $recipe->notes,
            'servings' => $data['servings'] ?? $recipe->servings,
            'cooked_weight_g' => array_key_exists('cooked_weight_g', $data)
                ? $data['cooked_weight_g']
                : $recipe->cooked_weight_g,
        ]);

        $recipe->save();

        if (array_key_exists('items', $data)) {
            $recipe->items()->delete();
            $this->syncItems($recipe, $data['items']);
        }

        return $recipe->fresh(['items']);
    }

    public function delete(Recipe $recipe): void
    {
        $recipe->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function syncItems(Recipe $recipe, array $items): void
    {
        foreach ($items as $position => $itemData) {
            $item = new RecipeItem([
                'recipe_id' => $recipe->id,
                'name' => $itemData['name'] ?? null,
                'quantity' => $itemData['quantity'],
                'unit' => $itemData['unit'] ?? 'g',
                'position' => $position,
            ]);

            if (! empty($itemData['food_id'])) {
                $this->applyFood($recipe, $item, $itemData);
            } else {
                $this->applyManual($item, $itemData);
            }

            $item->save();
        }

        $this->recompute($recipe);
    }

    /**
     * @param  array<string, mixed>  $itemData
     */
    private function applyFood(
        Recipe $recipe,
        RecipeItem $item,
        array $itemData
    ): void {
        $food = $this->foodService->findForUser(
            $recipe->user,
            (int) $itemData['food_id']
        );

        if ($food === null) {
            throw ValidationException::withMessages([
                'items' => 'One of the referenced foods is not available.',
            ]);
        }

        $unit = null;

        if (! empty($itemData['food_unit_id'])) {
            $unit = $food->foodUnits()->whereKey($itemData['food_unit_id'])->first();

            if ($unit === null) {
                throw ValidationException::withMessages([
                    'items' => 'One of the referenced food units is not '
                        .'available.',
                ]);
            }
        }

        $unitName = $unit?->unit ?? ($itemData['unit'] ?? 'g');

        $snapshot = $this->calculator->compute(
            $food,
            (float) $itemData['quantity'],
            $unitName,
            $unit
        );

        $item->food_id = $food->id;
        $item->food_unit_id = $unit?->id;
        $item->name = $itemData['name'] ?? $food->name;
        $item->unit = $unitName;
        $item->fill($snapshot);
        $item->weight_g = $food->base_unit === 'g'
            ? $this->calculator->toBaseUnits(
                $food,
                (float) $itemData['quantity'],
                $unitName
            )
            : null;
    }

    /**
     * @param  array<string, mixed>  $itemData
     */
    private function applyManual(
        RecipeItem $item,
        array $itemData
    ): void {
        if (empty($itemData['name'])) {
            throw ValidationException::withMessages([
                'items' => 'Either a food_id or a name is required '
                    .'for every recipe item.',
            ]);
        }

        $item->food_id = null;
        $item->food_unit_id = null;
        $item->name = $itemData['name'];
        $item->calories = $itemData['calories'] ?? null;
        $item->protein = $itemData['protein'] ?? null;
        $item->carbohydrates = $itemData['carbohydrates'] ?? null;
        $item->fat = $itemData['fat'] ?? null;
        $item->fiber = $itemData['fiber'] ?? null;
        $item->sugar = $itemData['sugar'] ?? null;
        $item->salt = $itemData['salt'] ?? null;
        $item->saturated_fat = $itemData['saturated_fat'] ?? null;
        $item->sodium = $itemData['sodium'] ?? null;
        $item->sodium_unit = $itemData['sodium_unit'] ?? null;
        $item->salt_derived = false;
        $item->weight_g = null;
    }

    private function recompute(Recipe $recipe): void
    {
        $items = $recipe->items()->get();

        $recipe->total_calories = $this->sumNutrient($items, 'calories');
        $recipe->total_protein = $this->sumNutrient($items, 'protein');
        $recipe->total_carbohydrates = $this->sumNutrient($items, 'carbohydrates');
        $recipe->total_fat = $this->sumNutrient($items, 'fat');
        $recipe->total_fiber = $this->sumNutrient($items, 'fiber');
        $recipe->total_sugar = $this->sumNutrient($items, 'sugar');
        $recipe->total_salt = $this->sumNutrient($items, 'salt');
        $recipe->total_sodium = $this->sumNutrient($items, 'sodium');
        $recipe->total_weight_g = $items->isEmpty()
            || $items->contains(fn ($item) => $item->weight_g === null)
                ? null
                : $items->sum(fn ($item) => (float) $item->weight_g);

        $recipe->save();
    }

    private function sumNutrient($items, string $field): float|int|null
    {
        if ($items->isEmpty()) {
            return 0;
        }

        $values = $items
            ->pluck($field)
            ->filter(fn ($value) => $value !== null);

        return $values->isEmpty() ? null : $values->sum();
    }
}
