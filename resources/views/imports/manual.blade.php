<x-dashboard-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm text-slate-500">Import bets</p>
                <h1 class="text-2xl font-semibold text-slate-900">Manual entry</h1>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Back to dashboard</a>
            </div>
        </div>
    </x-slot>

    @if (session('status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-section-card class="lg:col-span-2" title="Add a single bet" description="Fields mirror the CSV columns so you can add entries without a file.">
            <form method="POST" action="{{ route('imports.manual.store') }}" class="space-y-6">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-1">
                        <x-input-label for="placed_at" value="Date / Placed at" />
                        <x-text-input id="placed_at" name="placed_at" type="datetime-local" class="mt-1 block w-full" :value="old('placed_at', now()->format('Y-m-d\TH:i'))" required />
                        <x-input-error :messages="$errors->get('placed_at')" />
                    </div>

                    <div class="space-y-1">
                        <x-input-label for="settled_at" value="Settled at (optional)" />
                        <x-text-input id="settled_at" name="settled_at" type="datetime-local" class="mt-1 block w-full" :value="old('settled_at')" />
                        <x-input-error :messages="$errors->get('settled_at')" />
                    </div>

                    <div class="space-y-1">
                        <x-input-label for="event" value="Event" />
                        <x-text-input id="event" name="event" type="text" class="mt-1 block w-full" :value="old('event')" required />
                        <x-input-error :messages="$errors->get('event')" />
                    </div>

                    @php
                        $marketOptions = [
                            'Moneyline',
                            'Spread / Handicap',
                            'Total (Over/Under)',
                            'Both Teams To Score',
                            'Draw No Bet',
                            'Double Chance',
                            'Correct Score',
                            'Prop',
                            'Parlay',
                            'Same Game Parlay',
                        ];
                    @endphp
                    <div class="space-y-1">
                        <x-input-label for="market" value="Market" />
                        <select
                            id="market"
                            name="market"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                            required
                        >
                            <option value="">{{ __('Select market') }}</option>
                            @foreach ($marketOptions as $option)
                                <option value="{{ $option }}" @selected(old('market') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('market')" />
                    </div>

                    <div class="space-y-1">
                        <x-input-label for="selection" value="Selection" />
                        <x-text-input id="selection" name="selection" type="text" class="mt-1 block w-full" :value="old('selection')" required />
                        <x-input-error :messages="$errors->get('selection')" />
                    </div>

                    <div class="space-y-1">
                        <x-input-label for="stake" value="Stake" />
                        <x-text-input id="stake" name="stake" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('stake')" required />
                        <x-input-error :messages="$errors->get('stake')" />
                    </div>

                    <div class="space-y-1">
                        <x-input-label for="odds" value="Odds" />
                        <x-text-input id="odds" name="odds" type="number" step="0.001" min="0" class="mt-1 block w-full" :value="old('odds')" />
                        <x-input-error :messages="$errors->get('odds')" />
                    </div>

                    <div class="space-y-1">
                        <x-input-label for="result" value="Result" />
                        <select id="result" name="result" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                            @foreach (['won' => 'Won', 'lost' => 'Lost', 'pending' => 'Pending', 'void' => 'Void', 'cashout' => 'Cashout'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('result') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('result')" />
                    </div>

                    <div class="space-y-1">
                        <x-input-label for="profit" value="Profit / Return (optional)" />
                        <x-text-input id="profit" name="profit" type="number" step="0.01" class="mt-1 block w-full" :value="old('profit')" />
                        <x-input-error :messages="$errors->get('profit')" />
                    </div>

                    <div class="space-y-1">
                        <x-input-label for="currency" value="Currency" />
                        <select id="currency" name="currency" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @foreach (['USD' => 'USD — US Dollar', 'GBP' => 'GBP — British Pound', 'EUR' => 'EUR — Euro'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('currency', $preferredCurrency ?? 'USD') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('currency')" />
                    </div>
                </div>

                <p class="text-sm text-slate-500">Expected columns (any order): Date/Placed At, Settled At (optional), Event, Market, Selection, Stake, Odds, Result (Won/Lost/Pending/Void/Cashout), Profit/Return (optional).</p>

                <div class="flex items-center gap-3">
                    <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">Save bet</button>
                    <a href="{{ route('dashboard') }}" class="text-sm text-slate-500 hover:text-slate-700">Cancel</a>
                </div>
            </form>
        </x-section-card>

        <x-section-card title="Tips" description="Matches the CSV import columns">
            <ul class="space-y-2 text-sm text-slate-700">
                <li>Use local time for placed and settled dates.</li>
                <li>Profit is optional—we compute it from stake and odds for wins/losses.</li>
                <li>Result options mirror the CSV import: Won, Lost, Pending, Void, Cashout.</li>
                <li>Provider is saved as <code class="font-mono text-xs">manual</code> for manual entries.</li>
            </ul>
        </x-section-card>
    </div>
</x-dashboard-layout>


