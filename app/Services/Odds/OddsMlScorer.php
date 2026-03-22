<?php

namespace App\Services\Odds;

use App\Models\Bet;
use App\Models\MlPrediction;
use App\Models\OddsSnapshot;
use App\Services\Odds\Features\FeatureBuilder;
use App\Services\Odds\ModelArtifact;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class OddsMlScorer
{
    public function __construct(private OddsMlPipeline $pipeline, private ?FeatureBuilder $features = null, private ?ModelArtifact $artifact = null)
    {
        $this->features ??= app(FeatureBuilder::class);
        $this->artifact ??= app(ModelArtifact::class);
    }

    /**
     * Score bets using consensus odds as a baseline "model".
     *
     * @return array{scored:int,matched:int,skipped:int}
     */
    public function score(?int $userId = null, string $modelVersion = 'v0.1'): array
    {
        $bets = Bet::query()
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->whereNotNull('odds')
            ->orderByDesc('placed_at')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get();

        if ($bets->isEmpty()) {
            return ['scored' => 0, 'matched' => 0, 'skipped' => 0];
        }

        $snapshots = OddsSnapshot::query()
            ->where('market', 'h2h')
            ->orderByDesc('last_update')
            ->limit(1500)
            ->get();

        $matched = 0;
        $scored = 0;
        $skipped = 0;

        foreach ($bets as $bet) {
            $snapshot = $this->matchSnapshot($bet, $snapshots);
            if (! $snapshot) {
                $skipped++;
                continue;
            }

            $matched++;

            $selectionSide = $snapshot['selection_side'] ?? null;
            $consensusPrice = $snapshot['consensus_price'] ?? null;
            if (! $selectionSide || ! $consensusPrice) {
                $skipped++;
                continue;
            }

            $teamName = $snapshot['team_name'] ?? null;
            $feat = $this->features->forBet($bet, [
                'consensus_price' => $consensusPrice,
                'team_name' => $teamName,
                'opponent' => $snapshot['opponent'] ?? null,
            ]);

            $predictedProb = $this->artifact->predict($feat);
            $impliedProb = $bet->odds > 0 ? 1 / $bet->odds : null;
            $edge = ($predictedProb !== null && $impliedProb !== null)
                ? $predictedProb - $impliedProb
                : null;

            MlPrediction::updateOrCreate(
                [
                    'bet_id' => $bet->id,
                    'model_version' => $modelVersion,
                ],
                [
                    'market' => $bet->market,
                    'predicted_win_prob' => $predictedProb,
                    'implied_prob' => $impliedProb,
                    'edge' => $edge,
                    'generated_at' => now(),
                    'features' => [
                        'selection_side' => $selectionSide,
                        'team_name' => $teamName,
                        'consensus_price' => $consensusPrice,
                        'features' => $feat,
                        'odds' => $bet->odds,
                        'event' => $bet->event,
                        'snapshot_id' => $snapshot['id'] ?? null,
                        'match_score' => $snapshot['match_score'] ?? null,
                    ],
                ]
            );

            $scored++;
        }

        return [
            'scored' => $scored,
            'matched' => $matched,
            'skipped' => $skipped,
        ];
    }

    /**
     * Attempt to match a bet to a consensus snapshot by event/team names.
     *
     * @param  Collection<int, OddsSnapshot>  $snapshots
     * @return array<string,mixed>|null
     */
    protected function matchSnapshot(Bet $bet, Collection $snapshots): ?array
    {
        if (! $bet->event && ! $bet->selection) {
            return null;
        }

        $event = Str::lower((string) $bet->event);
        $selection = Str::lower((string) $bet->selection);

        $best = null;
        $bestScore = 0;

        foreach ($snapshots as $snapshot) {
            $homeRaw = (string) $snapshot->home_team;
            $awayRaw = (string) $snapshot->away_team;
            $home = Str::lower($homeRaw);
            $away = Str::lower($awayRaw);

            if ($home === '' && $away === '') {
                continue;
            }

            $homeMatch = $home !== '' && (Str::contains($event, $home) || Str::contains($selection, $home));
            $awayMatch = $away !== '' && (Str::contains($event, $away) || Str::contains($selection, $away));

            // Require at least one side match; boost score if both sides appear.
            if (! $homeMatch && ! $awayMatch) {
                continue;
            }

            $score = 0;
            $selectionSide = null;
            $consensusPrice = null;

            if ($snapshot->price_home !== null) {
                $score += 1;
            }
            if ($snapshot->price_away !== null) {
                $score += 1;
            }
            if ($snapshot->price_draw !== null) {
                $score += 0.5;
            }

            if ($homeMatch && Str::contains($selection, $home)) {
                $selectionSide = 'home';
                $consensusPrice = (float) $snapshot->price_home;
                $score += 2;
            } elseif ($awayMatch && Str::contains($selection, $away)) {
                $selectionSide = 'away';
                $consensusPrice = (float) $snapshot->price_away;
                $score += 2;
            } elseif (Str::contains($selection, 'draw') || Str::contains($selection, 'tie')) {
                $selectionSide = 'draw';
                $consensusPrice = $snapshot->price_draw !== null ? (float) $snapshot->price_draw : null;
                $score += 1;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = [
                    'id' => $snapshot->id,
                    'selection_side' => $selectionSide,
                    'consensus_price' => $consensusPrice,
                    'match_score' => $score,
                    'team_name' => $selectionSide === 'home' ? $homeRaw : ($selectionSide === 'away' ? $awayRaw : 'draw'),
                    'opponent' => $selectionSide === 'home' ? $awayRaw : $homeRaw,
                ];
            }
        }

        return $best;
    }
}


