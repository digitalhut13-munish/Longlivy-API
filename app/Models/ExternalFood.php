<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExternalFood extends Model
{
    protected $table = 'external_foods';

    protected $fillable = [
        'source',
        'source_id',
        'barcode',
        'name',
        'name_de',
        'brand',
        'category',
        'image_url',
        'base_amount',
        'base_unit',
        'nutrients',
        'units',
        'payload',
        'normalized',
        'attribution',
        'search_text',
        'retrieved_at',
    ];

    protected $casts = [
        'base_amount' => 'decimal:2',
        'nutrients' => 'array',
        'units' => 'array',
        'payload' => 'array',
        'normalized' => 'array',
        'retrieved_at' => 'datetime',
    ];
}
