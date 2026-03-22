<?php

namespace App\Services\Odds;

use App\Models\OddsSnapshot;
use Carbon\Carbon;
use Illuminate\Support\Facades\Config;

class OddsMlPipeline
{
    public function __construct(private OddsApiClient $client)
    {
    }

    /**
     * Fetch odds data and persist normalized snapshots for downstream ML tasks.
     *
     * @param  array<int, string>|null  $sportKeys
     * @param  array<int, string>|null  $markets
     */
    public function ingest(?array $sportKeys = null, ?array $markets = null, ?string $regions = null): array
    {
        $sportKeys ??= Config::get('services.odds_api.default_sports', []);
        $markets ??= Config::get('services.odds_api.default_markets', ['h2h']);
        $regions ??= Config::get('services.odds_api.default_regions', 'us,eu');

        $summary = [
            'sports' => $sportKeys,
            'markets' => $markets,
            'regions' => $regions,
            'events' => 0,
            'snapshots' => 0,
        ];

        foreach ($sportKeys as $sportKey) {
            $events = $this->client->fetchOdds($sportKey, [
                'regions' => $regions,
                'markets' => implode(',', $markets),
            ]);

            foreach ($events as $event) {
                $summary['events']++;
                foreach ($markets as $marketKey) {
                    $snapshot = $this->buildConsensusSnapshot($event, $marketKey);
                    if ($snapshot === null) {
                        continue;
                    }

                    OddsSnapshot::updateOrCreate(
                        [
                            'event_id' => $snapshot['event_id'],
                            'market' => $snapshot['market'],
                            'bookmaker' => $snapshot['bookmaker'],
                        ],
                        $snapshot
                    );

                    $summary['snapshots']++;
                }
            }
        }

        return $summary;
    }

    /**
     * @param  array<string, mixed>  $event
     */
    protected function buildConsensusSnapshot(array $event, string $marketKey): ?array
    {
        $eventId = $event['id'] ?? null;
        if (! $eventId) {
            return null;
        }

        $bookmakers = $event['bookmakers'] ?? [];
        if (! $bookmakers) {
            return null;
        }

        $homeTeam = $event['home_team'] ?? null;
        $awayTeam = $event['away_team'] ?? null;

        $prices = ['home' => [], 'away' => [], 'draw' => []];
        $lastUpdate = null;

        foreach ($bookmakers as $bookmaker) {
            $bookmakerLast = $this->parseDate($bookmaker['last_update'] ?? null);
            if ($bookmakerLast && (! $lastUpdate || $bookmakerLast->greaterThan($lastUpdate))) {
                $lastUpdate = $bookmakerLast;
            }

            foreach ($bookmaker['markets'] ?? [] as $market) {
                if (($market['key'] ?? null) !== $marketKey) {
                    continue;
                }

                foreach ($market['outcomes'] ?? [] as $outcome) {
                    $name = $outcome['name'] ?? null;
                    $price = $this->toFloat($outcome['price'] ?? null);
                    if (! $price) {
                        continue;
                    }

                    if ($name === $homeTeam) {
                        $prices['home'][] = $price;
                    } elseif ($name === $awayTeam) {
                        $prices['away'][] = $price;
                    } elseif (is_string($name) && in_array(strtolower($name), ['draw', 'tie'], true)) {
                        $prices['draw'][] = $price;
                    }
                }
            }
        }

        $avgHome = $this->average($prices['home']);
        $avgAway = $this->average($prices['away']);
        $avgDraw = $this->average($prices['draw']);

        if ($avgHome === null && $avgAway === null && $avgDraw === null) {
            return null;
        }

        return [
            'sport_key' => $event['sport_key'] ?? null,
            'sport_title' => $event['sport_title'] ?? null,
            'event_id' => $eventId,
            'market' => $marketKey,
            'bookmaker' => 'consensus',
            'commence_time' => $this->parseDate($event['commence_time'] ?? null),
            'last_update' => $lastUpdate,
            'home_team' => $homeTeam,
            'away_team' => $awayTeam,
            'price_home' => $avgHome,
            'price_away' => $avgAway,
            'price_draw' => $avgDraw,
            'implied_home' => $this->impliedProbability($avgHome),
            'implied_away' => $this->impliedProbability($avgAway),
            'implied_draw' => $this->impliedProbability($avgDraw),
            'raw_payload' => $event,
        ];
    }

    /**
     * @param  array<int, float>  $values
     */
    protected function average(array $values): ?float
    {
        $filtered = array_values(array_filter($values, fn ($v) => is_numeric($v)));
        if (count($filtered) === 0) {
            return null;
        }

        return array_sum($filtered) / count($filtered);
    }

    protected function impliedProbability(?float $price): ?float
    {
        if ($price === null || $price <= 0) {
            return null;
        }

        return 1 / $price;
    }

    protected function parseDate(null|string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    protected function toFloat(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
