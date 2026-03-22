<?php

namespace App\Http\Controllers;

use App\Events\BetCreated;
use App\Models\Bet;
use App\Services\BetImportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ImportController extends Controller
{
    public function manual(): View
    {
        return view('imports.manual');
    }

    public function manualStore(Request $request): RedirectResponse
    {
        $request->merge([
            'odds' => $request->filled('odds') ? $request->input('odds') : null,
            'profit' => $request->filled('profit') ? $request->input('profit') : null,
            'settled_at' => $request->filled('settled_at') ? $request->input('settled_at') : null,
            'currency' => $request->input('currency', $request->user()->preferred_currency ?? 'USD'),
        ]);

        $validated = $request->validate([
            'placed_at' => 'required|date',
            'settled_at' => 'nullable|date',
            'event' => 'required|string|max:180',
            'market' => 'required|string|max:120',
            'selection' => 'required|string|max:180',
            'stake' => 'required|numeric|min:0',
            'odds' => 'nullable|numeric|min:0',
            'result' => 'required|in:won,lost,pending,void,cashout',
            'profit' => 'nullable|numeric',
            'currency' => 'required|in:USD,EUR,GBP',
        ]);

        $stake = (float) $validated['stake'];
        $odds = isset($validated['odds']) ? (float) $validated['odds'] : null;
        $profit = isset($validated['profit']) ? (float) $validated['profit'] : null;
        $currency = strtoupper($validated['currency'] ?? ($request->user()->preferred_currency ?? 'USD'));

        if ($profit === null) {
            $profit = match ($validated['result']) {
                'won' => $this->calculateProfit($stake, $odds),
                'lost' => -1 * $stake,
                default => null,
            };
        }

        $bet = Bet::create([
            'user_id' => $request->user()->id,
            'provider' => 'manual',
            'event' => $validated['event'],
            'market' => $validated['market'],
            'selection' => $validated['selection'],
            'stake' => $stake,
            'odds' => $odds,
            'result' => $validated['result'],
            'profit' => $profit,
            'currency' => $currency,
            'placed_at' => Carbon::parse($validated['placed_at']),
            'settled_at' => ! empty($validated['settled_at'])
                ? Carbon::parse($validated['settled_at'])
                : null,
            'raw_meta' => [
                'source' => 'manual_form',
                'input' => $validated,
            ],
        ]);

        BetCreated::dispatch($bet);

        return redirect()
            ->route('dashboard')
            ->with('status', 'Bet added successfully.');
    }

    public function store(Request $request, BetImportService $importer): RedirectResponse
    {
        $validated = $request->validate([
            'provider' => 'required|string|max:50',
            'file' => 'required|file|mimes:csv,txt',
        ]);

        $result = $importer->import(
            $validated['file'],
            $validated['provider'],
            $request->user()->id,
            $request->user()->preferred_currency ?? 'USD'
        );

        $message = "{$result['imported']} bet(s) imported";
        if ($result['skipped'] > 0) {
            $message .= ", {$result['skipped']} skipped";
        }

        if (! empty($result['errors'])) {
            $message .= '. Errors: '.implode(' | ', $result['errors']);
        }

        return redirect()
            ->route('dashboard')
            ->with('status', $message);
    }

    protected function calculateProfit(float $stake, ?float $odds): float
    {
        if ($odds === null) {
            return 0.0;
        }

        return ($stake * $odds) - $stake;
    }
}

