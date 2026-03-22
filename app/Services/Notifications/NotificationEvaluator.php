<?php

namespace App\Services\Notifications;

use App\Models\Bet;
use App\Models\Notification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class NotificationEvaluator
{
    public const STAKE_TOLERANCE = 0.5; // 50% above suggested stake triggers alert

    public function evaluateAll(): array
    {
        $summary = ['users' => 0, 'created' => 0];

        User::chunk(100, function ($users) use (&$summary) {
            /** @var \App\Models\User $user */
            foreach ($users as $user) {
                $summary['users']++;
                $summary['created'] += $this->evaluateUser($user);
            }
        });

        return $summary;
    }

    public function evaluateUser(User $user): int
    {
        $created = 0;
        $bankroll = max((float) ($user->bankroll_amount ?? 0), 0);
        $exposureLimit = max((float) ($user->exposure_limit_pct ?? 0), 0);
        $flatPercent = max((float) ($user->flat_percent ?? 0), 0);
        $dailyLossLimit = max((float) ($user->daily_loss_limit ?? 0), 0);

        // 1) Exposure over limit (pending bets)
        if ($bankroll > 0 && $exposureLimit > 0) {
            $pending = Bet::query()
                ->where('user_id', $user->id)
                ->where('result', 'pending')
                ->get();

            $created += $this->exposureAlerts($user, $pending, $bankroll, $exposureLimit);
        }

        // 2) Daily loss threshold
        if ($dailyLossLimit > 0) {
            $created += $this->dailyLossAlert($user, $dailyLossLimit);
        }

        // 3) Stake exceeds suggested sizing (flat % baseline)
        if ($bankroll > 0 && $flatPercent > 0) {
            $created += $this->oversizeStakeAlerts($user, $bankroll, $flatPercent);
        }

        // 4) Lock-time reminders via per-bet remind_at stored in raw_meta
        $created += $this->reminderAlerts($user);

        return $created;
    }

    protected function exposureAlerts(User $user, Collection $pending, float $bankroll, float $threshold): int
    {
        $created = 0;

        // Only alert by selection to avoid multiple notifications per bet
        $created += $pending
            ->groupBy(fn (Bet $bet) => $bet->selection ?: 'Unspecified selection')
            ->map(function (Collection $group, $label) use ($user, $bankroll, $threshold) {
                $stake = (float) $group->sum('stake');
                $percent = $bankroll > 0 ? ($stake / $bankroll) * 100 : null;
                if ($percent === null || $percent < $threshold) {
                    return 0;
                }

                $message = __('Exposure on :label is :percent% (limit :limit%).', [
                    'label' => $label,
                    'percent' => number_format($percent, 2),
                    'limit' => number_format($threshold, 2),
                ]);

                return $this->createNotification(
                    $user,
                    "exposure:selection:{$label}",
                    'alert.exposure',
                    __('Exposure over limit'),
                    $message,
                    [
                        'label' => (string) $label,
                        'percent' => $percent,
                        'limit' => $threshold,
                        'group' => 'selection',
                    ]
                ) ? 1 : 0;
            })
            ->sum();

        return $created;
    }

    protected function dailyLossAlert(User $user, float $limit): int
    {
        $today = Carbon::today();
        $loss = Bet::query()
            ->where('user_id', $user->id)
            ->whereDate('placed_at', $today)
            ->whereIn('result', ['lost', 'cashout'])
            ->get()
            ->sum(function (Bet $bet) {
                $profit = (float) ($bet->profit ?? 0);
                return $profit < 0 ? abs($profit) : 0;
            });

        if ($loss <= 0 || $loss < $limit) {
            return 0;
        }

        $key = 'loss:'.$today->format('Y-m-d');
        $message = __('Daily loss reached :loss (limit :limit).', [
            'loss' => number_format($loss, 2),
            'limit' => number_format($limit, 2),
        ]);

        return $this->createNotification(
            $user,
            $key,
            'alert.loss',
            __('Daily loss threshold hit'),
            $message,
            [
                'loss' => $loss,
                'limit' => $limit,
                'date' => $today->toDateString(),
            ]
        ) ? 1 : 0;
    }

    protected function oversizeStakeAlerts(User $user, float $bankroll, float $flatPercent): int
    {
        $suggested = $bankroll * ($flatPercent / 100);
        if ($suggested <= 0) {
            return 0;
        }

        $threshold = $suggested * (1 + self::STAKE_TOLERANCE);
        $since = Carbon::now()->subDay();

        $bets = Bet::query()
            ->where('user_id', $user->id)
            ->where(function ($query) use ($since) {
                $query->whereNotNull('placed_at')->where('placed_at', '>=', $since);
                $query->orWhere(function ($q) use ($since) {
                    $q->whereNull('placed_at')->where('created_at', '>=', $since);
                });
            })
            ->get();

        $created = 0;
        foreach ($bets as $bet) {
            $stake = (float) ($bet->stake ?? 0);
            if ($stake <= $threshold) {
                continue;
            }

            $key = 'stake:bet:'.$bet->id;
            $message = __('Stake of :stake exceeds suggested :suggested (limit +:tolerance%).', [
                'stake' => number_format($stake, 2),
                'suggested' => number_format($suggested, 2),
                'tolerance' => (int) (self::STAKE_TOLERANCE * 100),
            ]);

            if ($this->createNotification(
                $user,
                $key,
                'alert.stake',
                __('Stake above guideline'),
                $message,
                [
                    'stake' => $stake,
                    'suggested' => $suggested,
                    'tolerance_percent' => self::STAKE_TOLERANCE * 100,
                    'bet_id' => $bet->id,
                ]
            )) {
                $created++;
            }
        }

        return $created;
    }

    protected function reminderAlerts(User $user): int
    {
        $pending = Bet::query()
            ->where('user_id', $user->id)
            ->where('result', 'pending')
            ->whereNotNull('raw_meta')
            ->get();

        $created = 0;
        foreach ($pending as $bet) {
            $remindAt = $bet->raw_meta['remind_at'] ?? null;
            if (! $remindAt) {
                continue;
            }

            try {
                $remind = Carbon::parse($remindAt);
            } catch (\Throwable $e) {
                continue;
            }

            if ($remind->isFuture()) {
                continue;
            }

            $key = 'reminder:bet:'.$bet->id;
            $message = __('Reminder to review bet on :selection (:market).', [
                'selection' => $bet->selection ?? $bet->event ?? __('this bet'),
                'market' => $bet->market ?? __('market'),
            ]);

            if ($this->createNotification(
                $user,
                $key,
                'alert.reminder',
                __('Bet reminder'),
                $message,
                [
                    'bet_id' => $bet->id,
                    'remind_at' => $remind->toIso8601String(),
                ]
            )) {
                $created++;
            }
        }

        return $created;
    }

    protected function createNotification(
        User $user,
        string $key,
        string $type,
        string $title,
        string $message,
        array $extra = []
    ): bool {
        $exists = Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->where('data->key', $key)
            ->exists();

        if ($exists) {
            return false;
        }

        Notification::query()->create([
            'id' => (string) Str::uuid(),
            'type' => $type,
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => array_merge([
                'key' => $key,
                'title' => $title,
                'message' => $message,
            ], $extra),
        ]);

        return true;
    }
}

