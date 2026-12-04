<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecipeItem extends Model
{
    protected $fillable = [
        'recipe_id',
        'food_id',
        'food_unit_id',
        'name',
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
        'weight_g',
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
        'weight_g' => 'decimal:2',
    ];

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
    }

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }

    public function foodUnit(): BelongsTo
    {
        return $this->belongsTo(FoodUnit::class);
    }
}
