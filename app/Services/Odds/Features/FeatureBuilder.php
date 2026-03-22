<?php

namespace App\Services\Odds\Features;

use App\Models\Bet;
use App\Models\OddsSnapshot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FeatureBuilder
{
    /**
     * @param  Bet  $bet
     * @param  array<string,mixed>  $snapshotData
     * @return array<string,float|null>
     */
    public function forBet(Bet $bet, array $snapshotData): array
    {
        $consensusPrice = $snapshotData['consensus_price'] ?? null;
        $consensusProb = $consensusPrice ? (1 / (float) $consensusPrice) : null;
        $impliedProb = $bet->odds ? (1 / (float) $bet->odds) : null;
        $team = $snapshotData['team_name'] ?? $bet->selection;
        $opponent = $snapshotData['opponent'] ?? null;

        return $this->baseFeatures($team, $opponent, $consensusProb, $impliedProb, $consensusPrice, $bet->user_id);
    }

    /**
     * @param  OddsSnapshot  $snapshot
     * @return array<string,float|null>
     */
    public function forSnapshot(OddsSnapshot $snapshot, string $teamName, ?bool $isHome): array
    {
        $consensusPrice = $isHome ? $snapshot->price_home : $snapshot->price_away;
        $consensusProb = $consensusPrice ? (1 / (float) $consensusPrice) : null;
        $opponent = $isHome ? $snapshot->away_team : $snapshot->home_team;

        // No bet odds here; implied_prob and line_value will be null.
        return $this->baseFeatures($teamName, $opponent, $consensusProb, null, $consensusPrice, null, $snapshot);
    }

    /**
     * @return array<string,float|null>
     */
    protected function baseFeatures(?string $team, ?string $opponent, ?float $consensusProb, ?float $impliedProb, ?float $consensusPrice, ?int $userId = null, ?OddsSnapshot $snapshot = null): array
    {
        $team = $team ?? '';
        $opponent = $opponent ?? '';
        $cleanTeam = Str::of($team)->trim()->toString();
        $cleanOpp = Str::of($opponent)->trim()->toString();

        $teamWin = $this->winRate($cleanTeam);
        $teamWinUser = $userId ? $this->winRate($cleanTeam, $userId) : null;
        $opponentWin = $this->winRate($cleanOpp);

        $recentTeamForm = $this->recentForm($cleanTeam, null);
        $recentUserForm = $userId ? $this->recentForm($cleanTeam, $userId) : null;

        $restDays = $this->restDays($cleanTeam, $snapshot);

        $priceEdge = ($consensusPrice && $impliedProb)
            ? ($consensusProb ?? 0) - $impliedProb
            : null;

        $lineValue = ($consensusProb !== null && $impliedProb !== null)
            ? $consensusProb - $impliedProb
            : null;

        return [
            'consensus_prob' => $consensusProb,
            'implied_prob' => $impliedProb,
            'price_edge' => $priceEdge,
            'team_win_rate_global' => $teamWin,
            'team_win_rate_user' => $teamWinUser,
            'opponent_win_rate_global' => $opponentWin,
            'rest_days' => $restDays,
            'recent_team_form' => $recentTeamForm,
            'recent_user_form' => $recentUserForm,
            'line_value' => $lineValue,
        ];
    }

    protected function winRate(string $team, ?int $userId = null): ?float
    {
        if ($team === '') {
            return null;
        }

        $query = Bet::where('selection', 'like', '%'.$team.'%')
            ->whereIn('result', ['won', 'lost']);

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $total = $query->count();
        if ($total === 0) {
            return null;
        }

        $wins = $query->clone()->where('result', 'won')->count();

        return $wins / $total;
    }

    protected function recentForm(string $team, ?int $userId = null): ?float
    {
        if ($team === '') {
            return null;
        }

        $query = Bet::where('selection', 'like', '%'.$team.'%')
            ->whereIn('result', ['won', 'lost'])
            ->orderByDesc('placed_at')
            ->orderByDesc('created_at')
            ->limit(10);

        if ($userId) {
            $query->where('user_id', $userId);
        }

        $bets = $query->get();
        $total = $bets->count();
        if ($total === 0) {
            return null;
        }

        $wins = $bets->where('result', 'won')->count();

        return $wins / $total;
    }

    protected function restDays(string $team, ?OddsSnapshot $snapshot = null): ?float
    {
        if ($team === '') {
            return null;
        }

        $lastBet = Bet::where('selection', 'like', '%'.$team.'%')
            ->orderByDesc('placed_at')
            ->orderByDesc('created_at')
            ->first();

        $ref = $snapshot?->commence_time ?? now();
        if (! $lastBet?->placed_at) {
            return null;
        }

        return max(0, $lastBet->placed_at->diffInDays($ref));
    }
}


