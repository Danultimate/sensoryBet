<?php

namespace App\Http\Controllers;

use App\Models\Bet;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class TrendsController extends Controller
{
    public function index()
    {
        $userId = Auth::id();

        $bets = Bet::where('user_id', $userId)
            ->orderBy('placed_at')
            ->orderBy('created_at')
            ->get();

        $cumulative = $this->cumulativeProfit($bets);
        $rolling = $this->rollingMetrics($bets);
        $byProvider = $this->groupProfit($bets, 'provider');
        $byMarket = $this->groupProfit($bets, 'market');
        $byOddsBucket = $this->oddsBuckets($bets);
        $stakesByTime = $this->stakesByTime($bets);
        $oddsDistribution = $this->oddsDistribution($bets);

        return view('trends.index', [
            'betCount' => $bets->count(),
            'cumulative' => $cumulative,
            'rolling' => $rolling,
            'byProvider' => $byProvider,
            'byMarket' => $byMarket,
            'byOddsBucket' => $byOddsBucket,
            'stakesByTime' => $stakesByTime,
            'oddsDistribution' => $oddsDistribution,
        ]);
    }

    protected function cumulativeProfit($bets): array
    {
        $points = [];
        $sum = 0;
        foreach ($bets as $bet) {
            $profit = $bet->profit ?? 0;
            $sum += (float) $profit;
            $points[] = [
                'date' => optional($bet->placed_at ?? $bet->created_at)->format('Y-m-d') ?? now()->format('Y-m-d'),
                'value' => round($sum, 2),
            ];
        }

        return [
            'labels' => array_column($points, 'date'),
            'data' => array_column($points, 'value'),
        ];
    }

    protected function rollingMetrics($bets): array
    {
        $days = [];
        $start = $bets->first()?->placed_at?->copy()->startOfDay() ?? now()->startOfDay();
        $end = now()->startOfDay();

        for ($date = $start; $date->lte($end); $date->addDay()) {
            $windowStart = $date->copy()->subDays(29);
            $window = $bets->filter(function ($bet) use ($windowStart, $date) {
                $placed = $bet->placed_at ?? $bet->created_at;
                return $placed && $placed->between($windowStart, $date->copy()->endOfDay());
            });

            $stake = (float) $window->sum('stake');
            $profit = (float) $window->sum('profit');
            $wins = $window->where('result', 'won')->count();
            $settled = $window->whereIn('result', ['won', 'lost', 'void', 'cashout'])->count();

            $roi = $stake > 0 ? $profit / $stake : 0;
            $hitRate = $settled > 0 ? $wins / $settled : 0;

            $days[] = [
                'date' => $date->format('Y-m-d'),
                'roi' => round($roi * 100, 2),
                'hit' => round($hitRate * 100, 2),
            ];
        }

        return [
            'labels' => array_column($days, 'date'),
            'roi' => array_column($days, 'roi'),
            'hit' => array_column($days, 'hit'),
        ];
    }

    protected function groupProfit($bets, string $field): array
    {
        $grouped = $bets->groupBy($field)->map(function ($items) {
            return [
                'profit' => (float) $items->sum('profit'),
                'stake' => (float) $items->sum('stake'),
            ];
        });

        return [
            'labels' => $grouped->keys()->values(),
            'profit' => $grouped->map(fn ($v) => round($v['profit'], 2))->values(),
            'stake' => $grouped->map(fn ($v) => round($v['stake'], 2))->values(),
        ];
    }

    protected function oddsBuckets($bets): array
    {
        $buckets = [
            '<1.5' => ['min' => 0, 'max' => 1.5],
            '1.5-2.0' => ['min' => 1.5, 'max' => 2.0],
            '2.0-3.0' => ['min' => 2.0, 'max' => 3.0],
            '>3.0' => ['min' => 3.0, 'max' => INF],
        ];

        $result = [];
        foreach ($buckets as $label => $range) {
            $filtered = $bets->filter(function ($bet) use ($range) {
                $odds = (float) ($bet->odds ?? 0);
                return $odds >= $range['min'] && $odds < $range['max'];
            });

            $result[$label] = [
                'profit' => (float) $filtered->sum('profit'),
                'count' => $filtered->count(),
            ];
        }

        return [
            'labels' => array_keys($result),
            'profit' => collect($result)->map(fn ($v) => round($v['profit'], 2))->values(),
            'count' => collect($result)->map(fn ($v) => $v['count'])->values(),
        ];
    }

    protected function stakesByTime($bets): array
    {
        $weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        $hours = range(0, 23);

        $matrix = array_fill(0, 7, array_fill(0, 24, 0));

        foreach ($bets as $bet) {
            $placed = $bet->placed_at ?? $bet->created_at;
            if (! $placed) {
                continue;
            }
            $dow = (int) $placed->dayOfWeek;
            $hour = (int) $placed->hour;
            $matrix[$dow][$hour] += (float) $bet->stake;
        }

        return [
            'labels' => $weekdays,
            'datasets' => array_map(function ($hour) use ($matrix) {
                return array_column($matrix, $hour);
            }, $hours),
            'hours' => $hours,
        ];
    }

    protected function oddsDistribution($bets): array
    {
        $histogram = [];

        foreach ($bets as $bet) {
            $odds = (float) ($bet->odds ?? 0);
            if ($odds <= 0) {
                continue;
            }
            $bucket = floor($odds * 10) / 10;
            $key = number_format($bucket, 1);
            $histogram[$key] = ($histogram[$key] ?? 0) + 1;
        }

        ksort($histogram, SORT_NUMERIC);

        return [
            'labels' => array_keys($histogram),
            'counts' => array_values($histogram),
        ];
    }
}

