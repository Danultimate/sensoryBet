<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WatchlistEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'label',
        'sport_key',
        'league',
        'market',
        'team',
        'min_edge',
        'notify',
        'quiet_hours',
    ];

    protected $casts = [
        'min_edge' => 'decimal:3',
        'notify' => 'boolean',
        'quiet_hours' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(WatchlistAlert::class);
    }
}


