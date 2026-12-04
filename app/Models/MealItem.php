<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealItem extends Model
{
    protected $fillable = [
        'meal_id',
        'food_id',
        'food_unit_id',
        'recipe_id',
        'name',
        'brand',
        'quantity',
        'unit',
        'calories',
        'protein',
        'carbohydrates',
        'fat',
        'fiber',
        'sugar',
        'salt',
        'salt_derived',
        'saturated_fat',
        'sodium',
        'sodium_unit',
        'position',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'calories' => 'decimal:2',
        'protein' => 'decimal:2',
        'carbohydrates' => 'decimal:2',
        'fat' => 'decimal:2',
        'fiber' => 'decimal:2',
        'sugar' => 'decimal:2',
        'salt' => 'decimal:2',
        'salt_derived' => 'boolean',
        'saturated_fat' => 'decimal:2',
        'sodium' => 'decimal:2',
    ];

    public function meal(): BelongsTo
    {
        return $this->belongsTo(Meal::class);
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }

    public function foodUnit(): BelongsTo
    {
        return $this->belongsTo(FoodUnit::class);
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }
}
