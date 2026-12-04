<?php

namespace App\Services\Nutrition;

use App\Events\NutritionDayChanged;
use App\Models\Food;
use App\Models\FoodUnit;
use App\Models\Meal;
use App\Models\MealItem;
use App\Models\Recipe;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class MealService
{
    public function __construct(
        private readonly FoodService $foodService,
        private readonly NutritionCalculator $calculator
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getMeals(
        User $user,
        array $filters = []
    ): LengthAwarePaginator {
        $query = $user->meals()->with('items')->orderByDesc('logged_at');

        if (! empty($filters['date'])) {
            $query->whereDate('date', $filters['date']);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('date', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('date', '<=', $filters['to']);
        }

        if (! empty($filters['meal_type'])) {
            $query->where('meal_type', $filters['meal_type']);
        }

        $perPage = (int) ($filters['per_page'] ?? 50);

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Meal
    {
        $timezone = $user->profile?->timezone() ?? 'UTC';

        $loggedAt = $this->resolveLoggedAt($data, $timezone);

        $mealDate = isset($data['date'])
            ? Carbon::parse($data['date'])->toDateString()
            : $loggedAt->copy()->setTimezone($timezone)->toDateString();

        $meal = new Meal([
            'user_id' => $user->id,
            'meal_type' => $data['meal_type'],
            'name' => $data['name'] ?? null,
            'logged_at' => $loggedAt,
            'date' => $mealDate,
            'notes' => $data['notes'] ?? null,
            'source' => $data['source'] ?? 'manual',
        ]);

        $meal->save();

        foreach ($data['items'] ?? [] as $itemData) {
            $this->addItem($meal, $itemData);
        }

        $this->notify($user, [$meal->date->toDateString()]);

        return $meal->fresh(['items']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Meal $meal, array $data): Meal
    {
        $previousDate = $meal->date->toDateString();
        $timezone = $meal->user->profile?->timezone() ?? 'UTC';

        if (isset($data['logged_at'])) {
            $data['logged_at'] = Carbon::parse(
                $data['logged_at']
            )->utc();

            // The day is derived in the profile's timezone from the
            // same instant.
            $data['date'] = Carbon::parse($data['logged_at'])
                ->setTimezone($timezone)
                ->toDateString();
        } elseif (isset($data['date'])) {
            $data['date'] = Carbon::parse($data['date'])->toDateString();
        }

        $meal->fill($data);
        $meal->save();

        $this->notify(
            $meal->user,
            [$previousDate, $meal->date->toDateString()]
        );

        return $meal->fresh(['items']);
    }

    public function delete(Meal $meal): void
    {
        $date = $meal->date->toDateString();
        $user = $meal->user;

        $meal->delete();

        $this->notify($user, [$date]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addItem(Meal $meal, array $data): MealItem
    {
        $item = new MealItem([
            'meal_id' => $meal->id,
            'name' => $data['name'] ?? null,
            'quantity' => $data['quantity'] ?? $data['servings'] ?? null,
            'unit' => $data['unit'] ?? 'g',
            'position' => $meal->items()->count(),
        ]);

        if (! empty($data['recipe_id'])) {
            $this->attachFromRecipe($item, $meal, $data);
        } elseif (! empty($data['food_id'])) {
            $this->attachFromFood($item, $meal, $data);
        } else {
            $this->attachManual($item, $data);
        }

        $item->save();

        $this->recomputeTotals($meal);

        $this->notify($meal->user, [$meal->date->toDateString()]);

        return $item;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateItem(
        Meal $meal,
        MealItem $item,
        array $data
    ): MealItem {
        if (isset($data['recipe_id'])) {
            $fresh = new MealItem(['meal_id' => $meal->id]);
            $this->attachFromRecipe($fresh, $meal, $data);
            $item->fill($fresh->getAttributes());
        } elseif (isset($data['food_id'])) {
            $fresh = new MealItem(['meal_id' => $meal->id]);
            $this->attachFromFood($fresh, $meal, $data);
            $item->fill($fresh->getAttributes());
        } elseif (
            isset($data['quantity'])
            || isset($data['unit'])
            || isset($data['food_unit_id'])
        ) {
            if ($item->food_id !== null) {
                $food = $this->foodService->findForUser(
                    $meal->user,
                    $item->food_id
                );

                if ($food !== null) {
                    $unit = $this->resolveFoodUnit(
                        $food,
                        $data['food_unit_id'] ?? null,
                        $data['unit'] ?? $item->unit
                    );

                    $snapshot = $this->calculator->compute(
                        $food,
                        (float) ($data['quantity'] ?? $item->quantity),
                        $unit?->unit ?? ($data['unit'] ?? $item->unit),
                        $unit
                    );

                    $item->quantity = $data['quantity'] ?? $item->quantity;
                    $item->unit = $unit?->unit ?? ($data['unit'] ?? $item->unit);
                    $item->food_unit_id = $unit?->id;
                    $item->fill($snapshot);
                }
            } else {
                $item->quantity = $data['quantity'] ?? $item->quantity;
                $item->unit = $data['unit'] ?? $item->unit;
                $this->applyManualValues($item, $data, true);
            }
        }

        if (isset($data['name'])) {
            $item->name = $data['name'];
        }

        $item->save();

        $this->recomputeTotals($meal);

        $this->notify($meal->user, [$meal->date->toDateString()]);

        return $item;
    }

    public function deleteItem(Meal $meal, MealItem $item): void
    {
        $date = $meal->date->toDateString();
        $user = $meal->user;

        $item->delete();

        $this->recomputeTotals($meal);

        $this->notify($user, [$date]);
    }

    /**
     * Quick action: append one food to the meal matching
     * (day, meal type), creating the meal when needed.
     *
     * @param  array<string, mixed>  $data
     */
    public function log(User $user, array $data): Meal
    {
        $timezone = $user->profile?->timezone() ?? 'UTC';

        $loggedAt = $this->resolveLoggedAt($data, $timezone);

        $date = $loggedAt->copy()->setTimezone($timezone)->toDateString();

        $meal = $user->meals()
            ->whereDate('date', $date)
            ->where('meal_type', $data['meal_type'])
            ->orderBy('id')
            ->first();

        if ($meal === null) {
            $meal = new Meal([
                'user_id' => $user->id,
                'meal_type' => $data['meal_type'],
                'logged_at' => $loggedAt,
                'date' => $date,
                'source' => 'manual',
            ]);

            $meal->save();
        }

        $this->addItem($meal, [
            'food_id' => $data['food_id'] ?? null,
            'recipe_id' => $data['recipe_id'] ?? null,
            'food_unit_id' => $data['food_unit_id'] ?? null,
            'servings' => $data['servings'] ?? null,
            'name' => $data['name'] ?? null,
            'quantity' => $data['quantity'] ?? null,
            'unit' => $data['unit'] ?? 'g',
            'calories' => $data['calories'] ?? null,
            'protein' => $data['protein'] ?? null,
            'carbohydrates' => $data['carbohydrates'] ?? null,
            'fat' => $data['fat'] ?? null,
            'fiber' => $data['fiber'] ?? null,
            'sugar' => $data['sugar'] ?? null,
            'salt' => $data['salt'] ?? null,
            'saturated_fat' => $data['saturated_fat'] ?? null,
            'sodium' => $data['sodium'] ?? null,
        ]);

        return $meal->fresh(['items']);
    }

    public function recomputeTotals(Meal $meal): void
    {
        $items = $meal->items()->get();

        $meal->total_calories = $this->sumNutrient($items, 'calories');
        $meal->total_protein = $this->sumNutrient($items, 'protein');
        $meal->total_carbohydrates = $this->sumNutrient($items, 'carbohydrates');
        $meal->total_fat = $this->sumNutrient($items, 'fat');
        $meal->total_fiber = $this->sumNutrient($items, 'fiber');
        $meal->total_sugar = $this->sumNutrient($items, 'sugar');
        $meal->total_sodium = $this->sumNutrient($items, 'sodium');
        $meal->total_salt = $this->sumNutrient($items, 'salt');

        $meal->save();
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

    /**
     * The instant is always stored as UTC; the calendar date is derived
     * separately in the user's profile timezone.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolveLoggedAt(array $data, string $timezone): Carbon
    {
        if (isset($data['logged_at'])) {
            return Carbon::parse($data['logged_at'])->utc();
        }

        if (isset($data['date'])) {
            return Carbon::parse($data['date'], $timezone)
                ->startOfDay()
                ->utc();
        }

        return Carbon::now($timezone)->utc();
    }

    /**
     * Signal that the nutrition data of the given days changed so
     * projections (energy balance, statistics) refresh themselves.
     *
     * @param  array<int, string>  $dates
     */
    private function notify(User $user, array $dates): void
    {
        NutritionDayChanged::dispatch($user, array_values($dates));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function attachFromFood(
        MealItem $item,
        Meal $meal,
        array $data
    ): void {
        $food = $this->foodService->findForUser(
            $meal->user,
            (int) $data['food_id']
        );

        if ($food === null) {
            throw ValidationException::withMessages([
                'food_id' => 'The selected food is not available.',
            ]);
        }

        $unit = $this->resolveFoodUnit(
            $food,
            $data['food_unit_id'] ?? null,
            $data['unit'] ?? 'g'
        );

        $snapshot = $this->calculator->compute(
            $food,
            (float) $data['quantity'],
            $unit?->unit ?? ($data['unit'] ?? 'g'),
            $unit
        );

        $item->food_id = $food->id;
        $item->food_unit_id = $unit?->id;
        $item->recipe_id = null;
        $item->name = $data['name'] ?? $food->name;
        $item->brand = $food->brand;
        $item->quantity = $data['quantity'];
        $item->unit = $unit?->unit ?? ($data['unit'] ?? 'g');
        $item->fill($snapshot);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function attachFromRecipe(
        MealItem $item,
        Meal $meal,
        array $data
    ): void {
        $recipe = Recipe::where('user_id', $meal->user_id)
            ->with('items')
            ->find($data['recipe_id']);

        if ($recipe === null) {
            throw ValidationException::withMessages([
                'recipe_id' => 'The selected recipe is not available.',
            ]);
        }

        $servings = (float) ($data['servings'] ?? $data['quantity'] ?? 1);
        $recipeServings = (float) $recipe->servings;

        if ($servings <= 0 || $recipeServings <= 0) {
            throw ValidationException::withMessages([
                'servings' => 'The servings must be greater than zero.',
            ]);
        }

        $factor = $servings / $recipeServings;

        $nutrients = [
            'calories' => $recipe->total_calories,
            'protein' => $recipe->total_protein,
            'carbohydrates' => $recipe->total_carbohydrates,
            'fat' => $recipe->total_fat,
            'fiber' => $recipe->total_fiber,
            'sugar' => $recipe->total_sugar,
            'salt' => $recipe->total_salt,
            'saturated_fat' => null,
            'sodium' => $recipe->total_sodium,
        ];

        $item->food_id = null;
        $item->food_unit_id = null;
        $item->recipe_id = $recipe->id;
        $item->name = $data['name'] ?? $recipe->name;
        $item->brand = null;
        $item->quantity = $servings;
        $item->unit = 'serving';

        foreach ($nutrients as $field => $value) {
            $item->{$field} = $value === null
                ? null
                : round((float) $value * $factor, 2);
        }

        $item->salt_derived = false;
        $item->sodium_unit = null;
    }

    private function resolveFoodUnit(
        Food $food,
        ?int $foodUnitId,
        string $unit
    ): ?FoodUnit {
        if ($foodUnitId === null) {
            return null;
        }

        $definition = $food->foodUnits()->whereKey($foodUnitId)->first();

        if ($definition === null) {
            throw ValidationException::withMessages([
                'food_unit_id' => 'The selected unit is not defined '
                    .'for this food.',
            ]);
        }

        return $definition;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function attachManual(
        MealItem $item,
        array $data
    ): void {
        if (empty($data['name'])) {
            throw ValidationException::withMessages([
                'food_id' => 'Either a food_id or a name is required.',
            ]);
        }

        if (! isset($data['calories'])) {
            throw ValidationException::withMessages([
                'calories' => 'The calories field is required for '
                    .'entries that are not linked to a food.',
            ]);
        }

        $item->food_id = null;
        $item->name = $data['name'];
        $item->brand = $data['brand'] ?? null;
        $item->quantity = $data['quantity'];
        $item->unit = $data['unit'] ?? 'g';

        $this->applyManualValues($item, $data, false);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyManualValues(
        MealItem $item,
        array $data,
        bool $onlyProvided
    ): void {
        $defaults = [
            'calories' => null,
            'protein' => null,
            'carbohydrates' => null,
            'fat' => null,
            'fiber' => null,
            'sugar' => null,
            'salt' => null,
            'saturated_fat' => null,
            'sodium' => null,
        ];

        foreach ($defaults as $field => $fallback) {
            if (array_key_exists($field, $data) && $data[$field] !== null) {
                $item->{$field} = $data[$field];
            } elseif (! $onlyProvided) {
                $item->{$field} = $fallback;
            }
        }
    }
}
