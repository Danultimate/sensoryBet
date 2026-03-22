<?php

namespace App\Services\Odds;

use App\Models\Bet;
use App\Models\Notification;
use App\Models\OddsSnapshot;
use App\Models\User;
use App\Models\WatchlistAlert;
use App\Models\WatchlistEntry;
use App\Services\Odds\Features\FeatureBuilder;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

class WatchlistService
{
    public function __construct(
        private FeatureBuilder $features,
        private ModelArtifact $artifact
    ) {
    }

    /**
     * @return array{count:int,limit:int,entries:\Illuminate\Support\Collection<int,WatchlistEntry>}
     */
    public function entries(User $user): array
    {
        $entries = WatchlistEntry::query()
            ->where('user_id', $user->id)
            ->orderBy('created_at')
            ->get();

        return [
            'count' => $entries->count(),
            'limit' => $this->limitForPlan($user->subscription_plan ?? 'free'),
            'entries' => $entries,
        ];
    }

    public function addEntry(User $user, array $data): WatchlistEntry
    {
        $limit = $this->limitForPlan($user->subscription_plan ?? 'free');
        $count = WatchlistEntry::where('user_id', $user->id)->count();
        if ($count >= $limit) {
            throw new \RuntimeException(__('Watchlist limit reached for your plan.'));
        }

        $defaults = [
            'market' => 'h2h',
            'min_edge' => Config::get('services.watchlist.default_min_edge', 0.025),
            'notify' => true,
        ];

        return WatchlistEntry::firstOrCreate(
            [
                'user_id' => $user->id,
                'sport_key' => $data['sport_key'],
                'market' => $data['market'] ?? 'h2h',
                'team' => $data['team'] ?? null,
            ],
            array_merge($defaults, $data, [
                'user_id' => $user->id,
            ])
        );
    }

    public function removeEntry(User $user, int $entryId): void
    {
        WatchlistEntry::query()
            ->where('user_id', $user->id)
            ->where('id', $entryId)
            ->delete();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function valueHits(User $user, int $limit = 10): array
    {
        /** @var EloquentCollection<int, WatchlistEntry> $entries */
        $entries = WatchlistEntry::query()
            ->where('user_id', $user->id)
            ->orderBy('created_at')
            ->get();

        if ($entries->isEmpty()) {
            return [];
        }

        $results = collect();
        $now = Carbon::now();

        foreach ($entries as $entry) {
            $snapshots = OddsSnapshot::query()
                ->where('sport_key', $entry->sport_key)
                ->where('market', $entry->market ?? 'h2h')
                ->where('bookmaker', 'consensus')
                ->whereNotNull('commence_time')
                ->where('commence_time', '>=', $now)
                ->orderBy('commence_time')
                ->limit(40)
                ->get();

            foreach ($snapshots as $snapshot) {
                $probRow = $this->probabilityForTeam($snapshot, $entry->team);
                if ($probRow === null) {
                    continue;
                }

                $edge = $probRow['prob'] - ($probRow['implied'] ?? 0.0);
                if ($edge < (float) $entry->min_edge) {
                    continue;
                }

                $payload = [
                    'entry_id' => $entry->id,
                    'snapshot_id' => $snapshot->id,
                    'team' => $probRow['team'],
                    'edge' => $edge,
                    'price' => $probRow['price'],
                    'prob' => $probRow['prob'],
                    'implied' => $probRow['implied'],
                    'event' => trim(($snapshot->home_team ?? '').' vs '.($snapshot->away_team ?? '')),
                    'commence' => $snapshot->commence_time,
                ];

                $results->push($payload);
                $this->maybeCreateAlert($user, $entry, $snapshot, $edge, $payload);
            }
        }

        return $results
            ->sortByDesc('edge')
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function clvSummary(User $user, int $sample = 120): array
    {
        $bets = Bet::query()
            ->where('user_id', $user->id)
            ->whereNotNull('odds')
            ->orderByDesc('placed_at')
            ->orderByDesc('created_at')
            ->limit($sample)
            ->get();

        $points = [];
        foreach ($bets as $bet) {
            $match = $this->findSnapshotForBet($bet);
            if (! $match) {
                continue;
            }

            $betImplied = $this->impliedFromOdds((float) $bet->odds);
            $closingImplied = $this->closingImpliedForBet($bet, $match);

            if ($betImplied === null || $closingImplied === null) {
                continue;
            }

            $clv = $betImplied - $closingImplied;
            $points[] = [
                'bet_id' => $bet->id,
                'event' => $bet->event ?? $bet->selection ?? __('Unknown event'),
                'market' => $bet->market ?? 'h2h',
                'clv' => $clv,
                'placed_at' => $bet->placed_at ?? $bet->created_at,
            ];
        }

        if (empty($points)) {
            return [
                'count' => 0,
                'avg' => null,
                'positive_pct' => null,
                'recent' => [],
            ];
        }

        $avg = collect($points)->avg('clv');
        $positivePct = collect($points)->filter(fn ($p) => $p['clv'] > 0)->count() / count($points);

        return [
            'count' => count($points),
            'avg' => $avg,
            'positive_pct' => $positivePct,
            'recent' => array_slice($points, 0, 3),
        ];
    }

    protected function limitForPlan(string $plan): int
    {
        $limits = Config::get('services.watchlist.limits', []);
        return (int) ($limits[$plan] ?? $limits['free'] ?? 3);
    }

    /**
     * @return array{team:string,prob:float,implied:?float,price:?float}|null
     */
    protected function probabilityForTeam(OddsSnapshot $snapshot, ?string $team): ?array
    {
        $team = $team ? trim($team) : null;
        $homeMatch = $team && $snapshot->home_team && Str::contains(Str::lower($snapshot->home_team), Str::lower($team));
        $awayMatch = $team && $snapshot->away_team && Str::contains(Str::lower($snapshot->away_team), Str::lower($team));

        $homeFeat = $this->features->forSnapshot($snapshot, (string) $snapshot->home_team, true);
        $awayFeat = $this->features->forSnapshot($snapshot, (string) $snapshot->away_team, false);

        $homeProb = $this->artifact->predict($homeFeat);
        $awayProb = $this->artifact->predict($awayFeat);

        if ($homeMatch && $homeProb !== null) {
            return [
                'team' => (string) $snapshot->home_team,
                'prob' => $homeProb,
                'implied' => $snapshot->implied_home !== null ? (float) $snapshot->implied_home : null,
                'price' => $snapshot->price_home,
            ];
        }

        if ($awayMatch && $awayProb !== null) {
            return [
                'team' => (string) $snapshot->away_team,
                'prob' => $awayProb,
                'implied' => $snapshot->implied_away !== null ? (float) $snapshot->implied_away : null,
                'price' => $snapshot->price_away,
            ];
        }

        // fallback to best side if team not provided
        if ($homeProb === null && $awayProb === null) {
            return null;
        }

        if ($homeProb >= ($awayProb ?? 0)) {
            return [
                'team' => (string) $snapshot->home_team ?: __('Home'),
                'prob' => $homeProb ?? 0,
                'implied' => $snapshot->implied_home !== null ? (float) $snapshot->implied_home : null,
                'price' => $snapshot->price_home,
            ];
        }

        return [
            'team' => (string) $snapshot->away_team ?: __('Away'),
            'prob' => $awayProb ?? 0,
            'implied' => $snapshot->implied_away !== null ? (float) $snapshot->implied_away : null,
            'price' => $snapshot->price_away,
        ];
    }

    protected function maybeCreateAlert(User $user, WatchlistEntry $entry, OddsSnapshot $snapshot, float $edge, array $payload): void
    {
        if (! $entry->notify) {
            return;
        }

        $windowMinutes = (int) Config::get('services.watchlist.alert_throttle_minutes', 45);
        $since = Carbon::now()->subMinutes(max($windowMinutes, 15));

        $exists = WatchlistAlert::query()
            ->where('watchlist_entry_id', $entry->id)
            ->where('odds_snapshot_id', $snapshot->id)
            ->where('triggered_at', '>=', $since)
            ->exists();

        if ($exists) {
            return;
        }

        $alert = WatchlistAlert::create([
            'user_id' => $user->id,
            'watchlist_entry_id' => $entry->id,
            'odds_snapshot_id' => $snapshot->id,
            'edge' => $edge,
            'message' => __('Value hit for :team in :event', [
                'team' => $payload['team'] ?? __('team'),
                'event' => $payload['event'] ?? __('event'),
            ]),
            'payload' => $payload,
            'triggered_at' => now(),
        ]);

        $this->createNotificationIfNeeded(
            $user,
            'watchlist:hit:'.$entry->id,
            __('Watchlist value hit'),
            $alert->message,
            $payload
        );
    }

    protected function impliedFromOdds(float $odds): ?float
    {
        if ($odds <= 0) {
            return null;
        }

        $implied = 1 / $odds;
        return max(0.0001, min(1.0, $implied));
    }

    protected function findSnapshotForBet(Bet $bet): ?OddsSnapshot
    {
        $placed = $bet->placed_at ?? $bet->created_at ?? Carbon::now();
        $start = $placed->copy()->subDays(3);
        $end = $placed->copy()->addDays(7);

        $event = Str::lower((string) ($bet->event ?? ''));
        $parts = preg_split('/\s+vs\.?\s+|\s+v\s+|@/i', $bet->event ?? '') ?: [];
        $teamA = trim($parts[0] ?? '');
        $teamB = trim($parts[1] ?? '');

        $query = OddsSnapshot::query()
            ->whereBetween('commence_time', [$start, $end])
            ->orderByDesc('last_update');

        if ($teamA !== '' && $teamB !== '') {
            $query->where(function ($q) use ($teamA, $teamB) {
                $q->where(function ($qq) use ($teamA, $teamB) {
                    $qq->where('home_team', 'like', '%'.$teamA.'%')
                        ->where('away_team', 'like', '%'.$teamB.'%');
                })->orWhere(function ($qq) use ($teamA, $teamB) {
                    $qq->where('home_team', 'like', '%'.$teamB.'%')
                        ->where('away_team', 'like', '%'.$teamA.'%');
                });
            });
        } elseif ($event !== '') {
            $query->where(function ($q) use ($event) {
                $q->where('home_team', 'like', '%'.$event.'%')
                    ->orWhere('away_team', 'like', '%'.$event.'%')
                    ->orWhere('event_id', 'like', '%'.$event.'%');
            });
        }

        return $query->first();
    }

    protected function closingImpliedForBet(Bet $bet, OddsSnapshot $snapshot): ?float
    {
        $selection = Str::lower((string) ($bet->selection ?? ''));
        $home = Str::lower((string) ($snapshot->home_team ?? ''));
        $away = Str::lower((string) ($snapshot->away_team ?? ''));

        if ($selection !== '') {
            if (Str::contains($selection, $home)) {
                return $snapshot->implied_home !== null ? (float) $snapshot->implied_home : null;
            }
            if (Str::contains($selection, $away)) {
                return $snapshot->implied_away !== null ? (float) $snapshot->implied_away : null;
            }
        }

        // fallback to best available implied
        if ($snapshot->implied_home !== null && $snapshot->implied_away !== null) {
            return min((float) $snapshot->implied_home, (float) $snapshot->implied_away);
        }

        return $snapshot->implied_home ?? $snapshot->implied_away ?? null;
    }

    protected function createNotificationIfNeeded(User $user, string $key, string $title, string $message, array $extra = []): void
    {
        $exists = Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $user->id)
            ->where('data->key', $key)
            ->exists();

        if ($exists) {
            return;
        }

        Notification::query()->create([
            'id' => (string) Str::uuid(),
            'type' => 'watchlist.hit',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => array_merge([
                'key' => $key,
                'title' => $title,
                'message' => $message,
            ], $extra),
        ]);
    }
}


