<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MlPrediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'bet_id',
        'market',
        'model_version',
        'predicted_win_prob',
        'implied_prob',
        'edge',
        'generated_at',
        'features',
    ];

    protected $casts = [
        'features' => 'array',
        'generated_at' => 'datetime',
        'predicted_win_prob' => 'decimal:4',
        'implied_prob' => 'decimal:4',
        'edge' => 'decimal:4',
    ];

    public function bet(): BelongsTo
    {
        return $this->belongsTo(Bet::class);
    }
}


