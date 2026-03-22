<?php

namespace App\Http\Controllers;

use App\Models\Bet;
use App\Models\MlPrediction;
use App\Models\OddsSnapshot;
use App\Services\Odds\WatchlistService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $userId = $user?->id ?? Auth::id();

        $baseQuery = Bet::where('user_id', $userId);

        $totalStake = (float) (clone $baseQuery)->sum('stake');
        $totalProfit = (float) (clone $baseQuery)->sum('profit');
        $wonCount = (int) (clone $baseQuery)->where('result', 'won')->count();
        $settledCount = (int) (clone $baseQuery)->whereIn('result', ['won', 'lost', 'void', 'cashout'])->count();
        $pendingCount = (int) (clone $baseQuery)->where('result', 'pending')->count();

        $roi = $totalStake > 0 ? $totalProfit / $totalStake : 0;
        $hitRate = $settledCount > 0 ? $wonCount / $settledCount : 0;

        $recentBets = Bet::where('user_id', $userId)
            ->orderByDesc('placed_at')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        $predictions = MlPrediction::whereIn('bet_id', $recentBets->pluck('id'))
            ->orderByDesc('generated_at')
            ->get()
            ->keyBy('bet_id');

        $byProvider = Bet::where('user_id', $userId)
            ->select('provider', DB::raw('COUNT(*) as total'), DB::raw('SUM(profit) as profit'))
            ->groupBy('provider')
            ->orderByDesc('total')
            ->get();

        $sortField = $request->get('market_sort', 'total');
        $direction = $request->get('dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $minBets = max((int) $request->get('min_bets', 0), 0);

        $byMarket = Bet::where('user_id', $userId)
            ->whereNotNull('market')
            ->select(
                'market',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(profit) as profit'),
                DB::raw('SUM(stake) as stake_sum'),
                DB::raw('AVG(odds) as avg_odds'),
                DB::raw("SUM(CASE WHEN result = 'won' THEN 1 ELSE 0 END) as wins")
            )
            ->groupBy('market')
            ->orderByDesc('total')
            ->get()
            ->map(function ($row) {
                $winRate = $row->total > 0 ? $row->wins / $row->total : 0;
                $implied = $row->avg_odds ? 1 / $row->avg_odds : null;
                $edge = $implied ? $winRate - $implied : null;

                $row->win_rate = $winRate;
                $row->implied = $implied;
                $row->edge = $edge;
                return $row;
            })
            ->filter(fn ($row) => $row->total >= $minBets);

        $byMarket = $byMarket->when(true, function ($collection) use ($sortField, $direction) {
            $sortCallback = match ($sortField) {
                'edge' => fn ($row) => $row->edge ?? -INF,
                'profit' => fn ($row) => $row->profit ?? 0,
                'win_rate' => fn ($row) => $row->win_rate ?? 0,
                default => fn ($row) => $row->total ?? 0,
            };

            return $direction === 'asc'
                ? $collection->sortBy($sortCallback, SORT_NATURAL)
                : $collection->sortByDesc($sortCallback, SORT_NATURAL);
        });

        $summary = [
            'totalStake' => $totalStake,
            'totalProfit' => $totalProfit,
            'roi' => $roi,
            'hitRate' => $hitRate,
            'betsCount' => (int) (clone $baseQuery)->count(),
            'pendingCount' => $pendingCount,
        ];

        $insights = $this->generateInsights($summary, $recentBets, $byProvider, $byMarket);
        $mlInsights = $this->generateMlInsights($recentBets, $predictions);
        $preferredSports = $this->preferredSports($user);
        $opportunities = $this->generateOpportunities($preferredSports);
        $watchlist = app(WatchlistService::class);
        $watchlistEntries = $watchlist->entries($user);
        $watchlistHits = $watchlist->valueHits($user, 6);
        $clv = $watchlist->clvSummary($user);

        $cumulative = $this->cumulativeProfit($baseQuery->orderBy('placed_at')->orderBy('created_at')->get());

        $access = [
            'live_scores' => $user?->hasFeature('live_scores') ?? false,
            'model_insights' => $user?->hasFeature('model_insights') ?? false,
            'predictions' => $user?->hasFeature('predictions') ?? false,
        ];

        if (! $access['model_insights']) {
            $insights = [];
        }

        if (! $access['predictions']) {
            $mlInsights = collect();
            $predictions = collect();
        }

        return view('dashboard.index', [
            'summary' => $summary,
            'recentBets' => $recentBets,
            'insights' => $insights,
            'mlInsights' => $mlInsights,
            'byProvider' => $byProvider,
            'byMarket' => $byMarket,
            'cumulative' => $cumulative,
            'marketSort' => $sortField,
            'marketDir' => $direction,
            'minBets' => $minBets,
            'predictions' => $predictions,
            'opportunities' => $opportunities,
            'access' => $access,
            'subscriptionPlan' => $user?->subscription_plan ?? 'free',
            'subscriptionStatus' => $user?->subscription_status ?? 'inactive',
            'subscriptionInterval' => $user?->subscription_interval,
            'watchlistEntries' => $watchlistEntries,
            'watchlistHits' => $watchlistHits,
            'clv' => $clv,
            'watchlistSports' => Config::get('services.odds_api.default_sports', []),
        ]);
    }

    protected function generateInsights(array $summary, Collection $recentBets, Collection $byProvider, Collection $byMarket): array
    {
        $insights = [];

        if ($summary['betsCount'] === 0) {
            $insights[] = 'Upload your first CSV from bwin, bet365, or William Hill to unlock insights.';
            return $insights;
        }

        if ($summary['roi'] > 0.05) {
            $insights[] = 'Positive ROI trend detected—consider increasing stakes on your strongest markets.';
        } elseif ($summary['roi'] < -0.05) {
            $insights[] = 'ROI is negative—tighten stake sizing and review markets with repeated losses.';
        } else {
            $insights[] = 'ROI is roughly breakeven—focus on refining selections and line shopping.';
        }

        if ($summary['hitRate'] > 0.55) {
            $insights[] = 'Win rate is healthy; evaluate whether odds capture enough value to sustain profit.';
        } elseif ($summary['hitRate'] < 0.45) {
            $insights[] = 'Win rate is low; look at lower-variance markets or smaller parlays.';
        }

        $pending = $summary['pendingCount'];
        if ($pending > 0) {
            $insights[] = $pending.' open bet(s) waiting to settle—keep bankroll liquidity in mind.';
        }

        $topProvider = $byProvider->sortByDesc('profit')->first();
        if ($topProvider && $topProvider->profit > 0) {
            $insights[] = 'Best ROI provider so far: '.$topProvider->provider.' (profit '.number_format((float) $topProvider->profit, 2).').';
        }

        $recentLoss = $recentBets->firstWhere('result', 'lost');
        if ($recentLoss && $recentLoss->market) {
            $insights[] = 'Recent loss on '.$recentLoss->market.' — consider reducing exposure there until trend improves.';
        }

        $edgeMarkets = $byMarket
            ->filter(fn ($row) => $row->total >= 3 && $row->avg_odds && $row->edge !== null);

        $bestMarket = $edgeMarkets->sortByDesc('edge')->first();
        $worstMarket = $edgeMarkets->sortBy('edge')->first();

        if ($bestMarket && $bestMarket->edge > 0.02) {
            $kelly = $this->halfKelly($bestMarket->edge, $bestMarket->avg_odds);
            $insights[] = 'Edge detected on '.$bestMarket->market.' (win rate '.number_format($bestMarket->win_rate * 100, 1).'%, implied '.number_format($bestMarket->implied * 100, 1).'%). Consider staking ~'.number_format($kelly * 100, 2).'% (half-Kelly) of your bankroll on this market.';
        }

        if ($worstMarket && $worstMarket->edge < -0.02) {
            $insights[] = 'Loss leader: '.$worstMarket->market.' (win rate '.number_format($worstMarket->win_rate * 100, 1).'%, implied '.number_format($worstMarket->implied * 100, 1).'%). Reduce volume or cap stakes here.';
        }

        return $insights;
    }

    protected function halfKelly(float $edge, float $odds): float
    {
        $b = max($odds - 1, 0.01);
        $kelly = $edge / $b;
        $kelly = max(min($kelly, 0.1), 0.0); // cap at 10%
        return $kelly / 2; // half-Kelly for safety
    }

    protected function generateMlInsights(Collection $recentBets, Collection $predictions): array
    {
        $insights = [];

        $scored = $recentBets->filter(fn ($bet) => $predictions->has($bet->id));
        if ($scored->isEmpty()) {
            $insights[] = 'No data yet. Add your first bets so the model can start working.';
            return $insights;
        }

        $ranked = $scored->map(function ($bet) use ($predictions) {
            $pred = $predictions->get($bet->id);
            return [
                'bet' => $bet,
                'edge' => $pred->edge,
                'prob' => $pred->predicted_win_prob,
            ];
        })->filter(fn ($row) => $row['edge'] !== null);

        $best = $ranked->sortByDesc('edge')->first();
        $worst = $ranked->sortBy('edge')->first();

        if ($best && $best['edge'] > 0) {
            $insights[] = 'Model likes '.$best['bet']->selection.' in '.$best['bet']->event.' (edge '.number_format($best['edge'] * 100, 1).'%).';
        }

        if ($worst && $worst['edge'] < 0) {
            $insights[] = 'Weak value flagged on '.$worst['bet']->selection.' in '.$worst['bet']->event.' (edge '.number_format($worst['edge'] * 100, 1).'%).';
        }

        if (empty($insights)) {
            $insights[] = 'Model scored bets, but no clear edges detected.';
        }

        return $insights;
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

    protected function preferredSports(?\App\Models\User $user): array
    {
        $default = Config::get('services.odds_api.default_sports', []);
        if (! $user) {
            return $default;
        }

        $saved = is_array($user->preferred_sports) ? array_values($user->preferred_sports) : [];
        $filtered = array_values(array_intersect($saved, $default));

        return !empty($filtered) ? $filtered : $default;
    }

    protected function generateOpportunities(array $preferredSports): array
    {
        if (empty($preferredSports)) {
            return [];
        }

        $now = Carbon::now();

        $snapshots = OddsSnapshot::query()
            ->where('market', 'h2h')
            ->where('bookmaker', 'consensus')
            ->whereNotNull('commence_time')
            ->whereIn('sport_key', $preferredSports)
            ->where('commence_time', '>=', $now)
            ->orderByDesc(DB::raw('CASE WHEN COALESCE(implied_home,0) >= COALESCE(implied_away,0) THEN COALESCE(implied_home,0) ELSE COALESCE(implied_away,0) END'))
            ->limit(50)
            ->get();

        $result = [];
        foreach ($snapshots as $snapshot) {
            $featureBuilder = app(\App\Services\Odds\Features\FeatureBuilder::class);
            $artifact = app(\App\Services\Odds\ModelArtifact::class);

            $homeFeat = $featureBuilder->forSnapshot($snapshot, (string) $snapshot->home_team, true);
            $awayFeat = $featureBuilder->forSnapshot($snapshot, (string) $snapshot->away_team, false);

            $homeProb = $artifact->predict($homeFeat);
            $awayProb = $artifact->predict($awayFeat);

            $bestSide = null;
            $bestProb = null;
            $bestPrice = null;

            if ($homeProb !== null && ($bestProb === null || $homeProb > $bestProb)) {
                $bestProb = $homeProb;
                $bestSide = $snapshot->home_team;
                $bestPrice = $snapshot->price_home;
            }

            if ($awayProb !== null && ($bestProb === null || $awayProb > $bestProb)) {
                $bestProb = $awayProb;
                $bestSide = $snapshot->away_team;
                $bestPrice = $snapshot->price_away;
            }

            if ($bestProb === null || $bestProb < 0.55) {
                continue;
            }

            $result[] = [
                'event' => trim(($snapshot->home_team ?? '').' vs '.($snapshot->away_team ?? '')),
                'team' => $bestSide,
                'prob' => $bestProb,
                'price' => $bestPrice,
                'commence' => $snapshot->commence_time,
                'sport' => $snapshot->sport_title ?? $snapshot->sport_key,
            ];

            if (count($result) >= 5) {
                break;
            }
        }

        return $result;
    }

    protected function modelProbabilityForSide(?string $teamName, ?float $consensusProb): ?float
    {
        if (! $teamName || $teamName === '') {
            return $consensusProb;
        }

        $history = $this->teamWinRate($teamName);
        if ($history === null) {
            return $consensusProb;
        }

        $consensus = $consensusProb ?? 0.5;
        $weighted = 0.65 * $consensus + 0.35 * $history;

        return max(0.02, min(0.98, $weighted));
    }

    protected function teamWinRate(string $teamName): ?float
    {
        static $cache = [];
        $key = mb_strtolower($teamName);

        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        $total = Bet::where('selection', 'like', '%'.$teamName.'%')
            ->whereIn('result', ['won', 'lost'])
            ->count();

        if ($total === 0) {
            $cache[$key] = null;
            return null;
        }

        $wins = Bet::where('selection', 'like', '%'.$teamName.'%')
            ->where('result', 'won')
            ->count();

        $rate = $wins / $total;
        $cache[$key] = $rate;

        return $rate;
    }
}

