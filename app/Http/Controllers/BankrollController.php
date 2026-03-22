<?php

namespace App\Http\Controllers;

use App\Models\Bet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class BankrollController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $settings = $this->settings($user);
        $suggestions = $this->suggestions($user, $settings);
        $exposureBreakdown = $this->exposureBreakdown($user, $settings);

        return view('bankroll.index', [
            'settings' => $settings,
            'suggestions' => $suggestions,
            'exposures' => $exposureBreakdown,
            'pendingCount' => $exposureBreakdown['pending_count'] ?? 0,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'bankroll_amount' => ['nullable', 'numeric', 'min:0'],
            'stake_method' => ['required', 'in:flat,kelly'],
            'flat_percent' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'kelly_fraction' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'daily_loss_limit' => ['nullable', 'numeric', 'min:0'],
            'exposure_limit_pct' => ['nullable', 'numeric', 'min:1', 'max:100'],
        ]);

        $user = $request->user();

        $user->bankroll_amount = $validated['bankroll_amount'] ?? null;
        $user->flat_percent = $validated['flat_percent'] ?? null;
        $user->use_kelly = ($validated['stake_method'] ?? 'flat') === 'kelly';
        $user->kelly_fraction = $validated['kelly_fraction'] ?? 0.5;
        $user->daily_loss_limit = $validated['daily_loss_limit'] ?? null;
        $user->exposure_limit_pct = $validated['exposure_limit_pct'] ?? null;

        $user->save();

        return Redirect::route('bankroll.index')->with('status', 'bankroll-updated');
    }

    protected function settings($user): array
    {
        return [
            'bankroll_amount' => $user->bankroll_amount ?? 0,
            'flat_percent' => $user->flat_percent ?? 1.0,
            'use_kelly' => (bool) ($user->use_kelly ?? false),
            'kelly_fraction' => $user->kelly_fraction ?? 0.5,
            'daily_loss_limit' => $user->daily_loss_limit ?? null,
            'exposure_limit_pct' => $user->exposure_limit_pct ?? 15,
        ];
    }

    protected function suggestions($user, array $settings): array
    {
        $bankroll = max((float) ($settings['bankroll_amount'] ?? 0), 0);
        $flatPercent = max((float) ($settings['flat_percent'] ?? 0), 0);

        $flatStake = $bankroll > 0 && $flatPercent > 0
            ? round($bankroll * ($flatPercent / 100), 2)
            : null;

        $history = Bet::query()
            ->where('user_id', $user->id)
            ->whereIn('result', ['won', 'lost'])
            ->whereNotNull('odds')
            ->where(function ($query) {
                $query->whereNull('placed_at')
                    ->orWhere('placed_at', '>=', Carbon::now()->subDays(90));
            })
            ->orderByDesc('placed_at')
            ->get();

        $settledCount = $history->count();
        $wins = $history->where('result', 'won')->count();
        $avgOdds = $history->avg('odds');

        $winRate = $settledCount > 0 ? $wins / $settledCount : null;
        $implied = $avgOdds ? 1 / (float) $avgOdds : null;
        $edge = ($winRate !== null && $implied !== null) ? $winRate - $implied : null;

        $fullKellyShare = null;
        $kellyStake = null;
        if ($edge !== null && $edge > 0 && $avgOdds) {
            $b = max($avgOdds - 1, 0.01);
            $fullKellyShare = min($edge / $b, 0.25);
            $kellyStake = $bankroll > 0
                ? round($bankroll * $fullKellyShare * ($settings['kelly_fraction'] ?? 0.5), 2)
                : null;
        }

        $todayLoss = Bet::query()
            ->where('user_id', $user->id)
            ->whereDate('placed_at', Carbon::today())
            ->whereIn('result', ['lost', 'cashout'])
            ->get()
            ->sum(function (Bet $bet) {
                $profit = (float) ($bet->profit ?? 0);
                return $profit < 0 ? abs($profit) : 0;
            });

        return [
            'bankroll' => $bankroll,
            'flat' => [
                'percent' => $flatPercent,
                'stake' => $flatStake,
            ],
            'kelly' => [
                'edge' => $edge,
                'win_rate' => $winRate,
                'avg_odds' => $avgOdds,
                'full_kelly_percent' => $fullKellyShare ? round($fullKellyShare * 100, 2) : null,
                'stake' => $kellyStake,
            ],
            'daily_loss' => $todayLoss,
            'daily_loss_limit' => $settings['daily_loss_limit'],
        ];
    }

    protected function exposureBreakdown($user, array $settings): array
    {
        $bankroll = max((float) ($settings['bankroll_amount'] ?? 0), 0);
        $threshold = max((float) ($settings['exposure_limit_pct'] ?? 15), 0);

        $pending = Bet::query()
            ->where('user_id', $user->id)
            ->where('result', 'pending')
            ->get();

        $byLeague = $this->exposureSummary($pending, $bankroll, $threshold, fn (Bet $bet) => $bet->league ?: 'Unspecified league');
        $bySelection = $this->exposureSummary($pending, $bankroll, $threshold, fn (Bet $bet) => $bet->selection ?: 'Unspecified selection');
        $byDay = $this->exposureSummary($pending, $bankroll, $threshold, function (Bet $bet) {
            $date = ($bet->placed_at ?? $bet->created_at) ?: Carbon::now();
            return $date instanceof Carbon ? $date->format('Y-m-d') : Carbon::parse($date)->format('Y-m-d');
        });

        return [
            'bankroll' => $bankroll,
            'threshold' => $threshold,
            'pending_count' => $pending->count(),
            'by_league' => $byLeague,
            'by_selection' => $bySelection,
            'by_day' => $byDay,
        ];
    }

    protected function exposureSummary(Collection $bets, float $bankroll, float $thresholdPct, callable $groupBy): array
    {
        if ($bets->isEmpty()) {
            return [];
        }

        return $bets
            ->groupBy($groupBy)
            ->map(function (Collection $group, $label) use ($bankroll, $thresholdPct) {
                $stake = (float) $group->sum('stake');
                $ratio = $bankroll > 0 ? $stake / $bankroll : null;
                $percent = $ratio !== null ? round($ratio * 100, 2) : null;

                return [
                    'label' => (string) $label,
                    'stake' => round($stake, 2),
                    'percent_of_bankroll' => $percent,
                    'over_limit' => $percent !== null ? $percent >= $thresholdPct : false,
                ];
            })
            ->sortByDesc('stake')
            ->values()
            ->all();
    }
}

