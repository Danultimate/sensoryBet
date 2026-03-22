<?php

namespace App\Http\Controllers;

use App\Models\Bet;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;

class BetHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        [$query, $summary] = $this->filteredQuery($user->id, $request);
        $bets = $query->paginate(25)->appends($request->query());

        return view('bets.index', [
            'bets' => $bets,
            'summary' => $summary,
            'filters' => $this->currentFilters($request),
        ]);
    }

    public function export(Request $request)
    {
        $user = $request->user();
        [$query] = $this->filteredQuery($user->id, $request, false);
        $bets = $query->limit(5000)->get(); // export cap

        $rows = [];
        $rows[] = [
            'Placed At', 'Event', 'Market', 'Selection', 'Stake', 'Odds', 'Result', 'Profit', 'Provider', 'League', 'Sport', 'Bet Type',
        ];

        foreach ($bets as $bet) {
            $rows[] = [
                optional($bet->placed_at)->format('Y-m-d H:i') ?? '',
                $bet->event,
                $bet->market,
                $bet->selection,
                $bet->stake,
                $bet->odds,
                $bet->result,
                $bet->profit,
                $bet->provider,
                $bet->league,
                $bet->sport,
                $bet->bet_type,
            ];
        }

        $csv = $this->toCsv($rows);

        return Response::make($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="bets_export.csv"',
        ]);
    }

    /**
     * @return array{0:\Illuminate\Database\Eloquent\Builder,1:array<string,mixed>}
     */
    protected function filteredQuery(int $userId, Request $request, bool $withSummary = true): array
    {
        $filters = $this->currentFilters($request);

        $query = Bet::query()->where('user_id', $userId);

        if ($filters['date_from']) {
            $query->whereDate('placed_at', '>=', $filters['date_from']);
        }
        if ($filters['date_to']) {
            $query->whereDate('placed_at', '<=', $filters['date_to']);
        }
        if ($filters['sport']) {
            $query->where('sport', $filters['sport']);
        }
        if ($filters['league']) {
            $query->where('league', 'like', '%'.$filters['league'].'%');
        }
        if ($filters['market']) {
            $query->where('market', 'like', '%'.$filters['market'].'%');
        }
        if ($filters['provider']) {
            $query->where('provider', $filters['provider']);
        }
        if ($filters['result']) {
            $query->where('result', $filters['result']);
        }
        if ($filters['min_stake']) {
            $query->where('stake', '>=', $filters['min_stake']);
        }
        if ($filters['max_stake']) {
            $query->where('stake', '<=', $filters['max_stake']);
        }
        if ($filters['min_odds']) {
            $query->where('odds', '>=', $filters['min_odds']);
        }
        if ($filters['max_odds']) {
            $query->where('odds', '<=', $filters['max_odds']);
        }
        if ($filters['search']) {
            $query->where(function ($q) use ($filters) {
                $term = '%'.$filters['search'].'%';
                $q->where('event', 'like', $term)
                    ->orWhere('selection', 'like', $term)
                    ->orWhere('market', 'like', $term);
            });
        }

        $sort = $request->get('sort', 'placed_at');
        $dir = $request->get('dir', 'desc') === 'asc' ? 'asc' : 'desc';
        $allowedSort = ['placed_at', 'stake', 'odds', 'profit', 'result'];
        if (! in_array($sort, $allowedSort, true)) {
            $sort = 'placed_at';
        }

        $query->orderBy($sort, $dir)->orderBy('id', 'desc');

        $summary = [
            'totalBets' => 0,
            'totalStake' => 0.0,
            'totalProfit' => 0.0,
            'roi' => 0.0,
            'hitRate' => 0.0,
        ];

        if ($withSummary) {
            $base = clone $query;
            $summary['totalBets'] = (int) $base->count();
            $summary['totalStake'] = (float) $base->sum('stake');
            $summary['totalProfit'] = (float) $base->sum('profit');
            $wins = (int) (clone $base)->where('result', 'won')->count();
            $settled = (int) (clone $base)->whereIn('result', ['won', 'lost', 'void', 'cashout'])->count();
            $summary['roi'] = $summary['totalStake'] > 0 ? $summary['totalProfit'] / $summary['totalStake'] : 0;
            $summary['hitRate'] = $settled > 0 ? $wins / $settled : 0;
        }

        return [$query, $summary];
    }

    /**
     * @return array<string, mixed>
     */
    protected function currentFilters(Request $request): array
    {
        $defaultFrom = Carbon::now()->subDays(180)->toDateString();

        return [
            'date_from' => $request->get('date_from', $defaultFrom),
            'date_to' => $request->get('date_to'),
            'sport' => $request->get('sport'),
            'league' => $request->get('league'),
            'market' => $request->get('market'),
            'provider' => $request->get('provider'),
            'result' => $request->get('result'),
            'min_stake' => $request->get('min_stake'),
            'max_stake' => $request->get('max_stake'),
            'min_odds' => $request->get('min_odds'),
            'max_odds' => $request->get('max_odds'),
            'search' => $request->get('search'),
        ];
    }

    protected function toCsv(array $rows): string
    {
        $fh = fopen('php://temp', 'r+');
        foreach ($rows as $row) {
            fputcsv($fh, $row);
        }
        rewind($fh);
        return stream_get_contents($fh) ?: '';
    }
}

