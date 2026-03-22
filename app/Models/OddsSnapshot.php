<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OddsSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'sport_key',
        'sport_title',
        'event_id',
        'market',
        'bookmaker',
        'commence_time',
        'last_update',
        'home_team',
        'away_team',
        'price_home',
        'price_away',
        'price_draw',
        'implied_home',
        'implied_away',
        'implied_draw',
        'raw_payload',
    ];

    protected $casts = [
        'raw_payload' => 'array',
        'commence_time' => 'datetime',
        'last_update' => 'datetime',
        'price_home' => 'decimal:3',
        'price_away' => 'decimal:3',
        'price_draw' => 'decimal:3',
        'implied_home' => 'decimal:4',
        'implied_away' => 'decimal:4',
        'implied_draw' => 'decimal:4',
    ];
}


