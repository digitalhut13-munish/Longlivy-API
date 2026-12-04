<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FoodUnit extends Model
{
    protected $fillable = [
        'food_id',
        'unit',
        'label_en',
        'label_de',
        'grams',
        'milliliters',
        'is_default',
    ];

    protected $casts = [
        'grams' => 'decimal:2',
        'milliliters' => 'decimal:2',
        'is_default' => 'boolean',
    ];

    public function food(): BelongsTo
    {
        return $this->belongsTo(Food::class);
    }
}
