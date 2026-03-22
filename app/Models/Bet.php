<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bet extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'provider',
        'sport',
        'league',
        'event',
        'market',
        'selection',
        'bet_type',
        'stake',
        'odds',
        'result',
        'profit',
        'currency',
        'placed_at',
        'settled_at',
        'raw_meta',
    ];

    protected $casts = [
        'raw_meta' => 'array',
        'placed_at' => 'datetime',
        'settled_at' => 'datetime',
        'stake' => 'decimal:2',
        'profit' => 'decimal:2',
        'odds' => 'decimal:3',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
