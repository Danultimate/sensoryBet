<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WatchlistAlert extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'watchlist_entry_id',
        'odds_snapshot_id',
        'edge',
        'message',
        'payload',
        'triggered_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'triggered_at' => 'datetime',
        'edge' => 'decimal:4',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(WatchlistEntry::class, 'watchlist_entry_id');
    }

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(OddsSnapshot::class, 'odds_snapshot_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}


