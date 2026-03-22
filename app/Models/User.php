<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'preferred_currency',
        'language',
        'preferred_sports',
        'subscription_plan',
        'subscription_interval',
        'subscription_status',
        'stripe_customer_id',
        'stripe_subscription_id',
        'current_period_end',
        'bankroll_amount',
        'flat_percent',
        'use_kelly',
        'kelly_fraction',
        'daily_loss_limit',
        'exposure_limit_pct',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'preferred_sports' => 'array',
            'current_period_end' => 'datetime',
            'bankroll_amount' => 'decimal:2',
            'flat_percent' => 'decimal:2',
            'use_kelly' => 'boolean',
            'kelly_fraction' => 'decimal:3',
            'daily_loss_limit' => 'decimal:2',
            'exposure_limit_pct' => 'decimal:2',
        ];
    }

    /**
     * Default attribute values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'preferred_currency' => 'USD',
        'language' => 'en',
        'subscription_plan' => 'free',
        'subscription_status' => 'inactive',
        'use_kelly' => false,
        'kelly_fraction' => 0.5,
        'exposure_limit_pct' => 15,
    ];

    public const PLAN_FREE = 'free';
    public const PLAN_PRO = 'pro';
    public const PLAN_ELITE = 'elite';

    protected array $planRank = [
        self::PLAN_FREE => 0,
        self::PLAN_PRO => 1,
        self::PLAN_ELITE => 2,
    ];

    public function isPaid(): bool
    {
        return $this->hasPlanAtLeast(self::PLAN_PRO) && in_array($this->subscription_status, ['active', 'trialing'], true);
    }

    public function hasPlanAtLeast(string $plan): bool
    {
        $current = $this->planRank[$this->subscription_plan] ?? 0;
        $required = $this->planRank[$plan] ?? 0;

        return $current >= $required;
    }

    public function hasFeature(string $feature): bool
    {
        $requiredPlan = match ($feature) {
            'live_scores', 'model_insights' => self::PLAN_PRO,
            'predictions' => self::PLAN_ELITE,
            default => self::PLAN_FREE,
        };

        return $this->hasPlanAtLeast($requiredPlan);
    }
}
