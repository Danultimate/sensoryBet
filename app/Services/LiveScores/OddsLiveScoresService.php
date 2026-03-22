<?php

namespace App\Services\LiveScores;

use App\Services\Odds\OddsApiClient;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;

class OddsLiveScoresService
{
    public function __construct(private OddsApiClient $client)
    {
    }

    /**
     * Refresh and cache latest completed results for the given sports.
     *
     * @param  array<int, string>  $sportKeys
     * @param  int  $limit
     * @return array<int, array<string, mixed>>
     */
    public function refreshLatestResults(array $sportKeys, int $limit = 12): array
    {
        $sports = array_values(array_filter($sportKeys));
        if (empty($sports)) {
            return [];
        }

        $limit = max(1, min($limit, 20));
        $ttl = (int) Config::get('services.odds_api.scores_latest_ttl', 7200);
        $cacheKey = 'latest_scores_results';

        $all = [];
        foreach ($sports as $sportKey) {
            $scores = $this->client->fetchScores($sportKey, [
                'perPage' => $limit,
            ]);

            foreach ($scores as $score) {
                $normalized = $this->normalizeCompleted($score);
                if ($normalized) {
                    $all[] = $normalized;
                }
            }
        }

        usort($all, fn ($a, $b) => strcmp($b['start_time'] ?? '', $a['start_time'] ?? ''));
        $latest = array_slice($all, 0, $limit);

        Cache::put($cacheKey, [
            'data' => $latest,
            'cached_at' => Carbon::now()->toIso8601String(),
        ], $ttl);

        return $latest;
    }

    /**
     * Return cached latest results (no external calls).
     *
     * @return array{data: array<int, array<string,mixed>>, cached_at?: string}|array
     */
    public function cachedLatestResults(): array
    {
        return Cache::get('latest_scores_results', ['data' => [], 'cached_at' => null]);
    }

    /**
     * @param  array<int, string>  $sportKeys
     * @param  int  $limit
     * @return array<int, array<string, mixed>>
     */
    public function fetch(array $sportKeys, int $limit = 10): array
    {
        $sports = array_values(array_filter($sportKeys));
        if (empty($sports)) {
            return [];
        }

        $limit = max(1, min($limit, 20));
        $ttl = (int) Config::get('services.odds_api.scores_ttl', 60);
        $cacheKey = 'live_scores_odds:'.md5(json_encode([$sports, $limit]));

        return Cache::remember($cacheKey, $ttl, function () use ($sports, $limit) {
            $all = [];
            foreach ($sports as $sportKey) {
                $scores = $this->client->fetchScores($sportKey, [
                    'perPage' => $limit,
                ]);
                foreach ($scores as $score) {
                    $normalized = $this->normalizeScore($score);
                    if ($normalized) {
                        $all[] = $normalized;
                    }
                }
            }

            // keep only first $limit fixtures overall, preferring most recent start
            usort($all, fn ($a, $b) => strcmp($b['start_time'] ?? '', $a['start_time'] ?? ''));

            return array_slice($all, 0, $limit);
        });
    }

    /**
     * @param  array<string, mixed>  $score
     */
    protected function normalizeScore(array $score): ?array
    {
        // Only keep live or recently started games
        $completed = (bool) ($score['completed'] ?? false);
        if ($completed) {
            return null;
        }

        $commence = $this->parseIso($score['commence_time'] ?? null);
        if (! $commence) {
            return null;
        }

        // keep fixtures started within last 3h or currently live
        $now = Carbon::now();
        if ($commence->greaterThan($now->copy()->addHours(1))) {
            return null;
        }

        $home = $score['home_team'] ?? null;
        $away = $score['away_team'] ?? null;
        if (! $home && ! $away) {
            return null;
        }

        [$homeScore, $awayScore] = $this->extractScores($score, $home, $away);

        return [
            'id' => $score['id'] ?? null,
            'league' => $score['sport_title'] ?? $score['sport_key'] ?? null,
            'sport' => $score['sport_key'] ?? null,
            'home' => [
                'name' => $home,
                'score' => is_numeric($homeScore) ? (int) $homeScore : null,
            ],
            'away' => [
                'name' => $away,
                'score' => is_numeric($awayScore) ? (int) $awayScore : null,
            ],
            'status' => $score['scores']['status'] ?? ($score['completed'] ? 'FT' : 'LIVE'),
            'start_time' => $commence->toIso8601String(),
        ];
    }

    protected function parseIso(?string $value): ?Carbon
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

    /**
     * Normalize completed scores for latest results.
     *
     * @param  array<string, mixed>  $score
     */
    protected function normalizeCompleted(array $score): ?array
    {
        $completed = (bool) ($score['completed'] ?? false);
        if (! $completed) {
            return null;
        }

        $commence = $this->parseIso($score['commence_time'] ?? null);
        if (! $commence) {
            return null;
        }

        $home = $score['home_team'] ?? null;
        $away = $score['away_team'] ?? null;
        if (! $home && ! $away) {
            return null;
        }

        [$homeScore, $awayScore] = $this->extractScores($score, $home, $away);
        [$homeScore, $awayScore] = $this->extractScores($score, $home, $away);

        return [
            'id' => $score['id'] ?? null,
            'league' => $score['sport_title'] ?? $score['sport_key'] ?? null,
            'sport' => $score['sport_key'] ?? null,
            'home' => [
                'name' => $home,
                'score' => is_numeric($homeScore) ? (int) $homeScore : null,
            ],
            'away' => [
                'name' => $away,
                'score' => is_numeric($awayScore) ? (int) $awayScore : null,
            ],
            'status' => 'FT',
            'start_time' => $commence->toIso8601String(),
        ];
    }

    /**
     * Extract home/away scores with multiple fallbacks.
     *
     * @param  array<string,mixed>  $score
     * @return array{0:int|null,1:int|null}
     */
    protected function extractScores(array $score, ?string $home, ?string $away): array
    {
        $homeScore = $score['scores']['home_score'] ?? $score['home_score'] ?? null;
        $awayScore = $score['scores']['away_score'] ?? $score['away_score'] ?? null;

        // Fallback: odds api may return scores as list entries
        if ((is_null($homeScore) || is_null($awayScore)) && isset($score['scores']) && is_array($score['scores'])) {
            $scoresArr = $score['scores'];
            $isAssoc = array_keys($scoresArr) !== range(0, count($scoresArr) - 1);
            if (! $isAssoc) {
                foreach ($scoresArr as $entry) {
                    $name = strtolower((string) ($entry['name'] ?? ''));
                    $val = $entry['score'] ?? null;
                    if (!is_numeric($val)) {
                        continue;
                    }
                    if ($home && strtolower($home) === $name) {
                        $homeScore = (int) $val;
                    } elseif ($away && strtolower($away) === $name) {
                        $awayScore = (int) $val;
                    } elseif (! $homeScore) {
                        $homeScore = (int) $val;
                    } elseif (! $awayScore) {
                        $awayScore = (int) $val;
                    }
                }
            }
        }

        // Fallback: single "score" string like "1-2"
        if ((is_null($homeScore) || is_null($awayScore)) && isset($score['score'])) {
            $parts = explode('-', (string) $score['score']);
            if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                $homeScore = $homeScore ?? (int) $parts[0];
                $awayScore = $awayScore ?? (int) $parts[1];
            }
        }

        return [
            is_numeric($homeScore) ? (int) $homeScore : null,
            is_numeric($awayScore) ? (int) $awayScore : null,
        ];
    }
}

