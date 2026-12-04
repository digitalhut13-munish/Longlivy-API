<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BodyFatLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'percentage',
        'logged_at',
        'method',
        'source',
    ];

    protected $casts = [
        'percentage' => 'decimal:1',
        'logged_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
