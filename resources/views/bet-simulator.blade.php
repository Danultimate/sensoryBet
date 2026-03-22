@php
    $currency = strtoupper(Auth::user()->preferred_currency ?? 'USD');
    $currencySymbols = ['USD' => '$', 'EUR' => '€', 'GBP' => '£'];
    $currencySymbol = $currencySymbols[$currency] ?? '$';
    $locale = str_replace('_', '-', app()->getLocale() ?? 'en');
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Bet Simulator') }}
                </h2>
                <p class="text-sm text-gray-500">
                    {{ __('Experiment with stake, odds, and legs to preview your potential outcomes before placing a bet.') }}
                </p>
            </div>
        </div>
    </x-slot>

    <div class="py-8" data-currency="{{ $currency }}" data-locale="{{ $locale }}">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="grid lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <div class="bg-white shadow sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-semibold text-gray-900">{{ __('Simulation inputs') }}</h3>
                            <p class="text-sm text-gray-500">{{ __('Use decimal odds. Legs let you approximate a parlay with similar odds per leg.') }}</p>
                        </div>

                        <div class="p-6 space-y-6">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="space-y-1">
                                    <span class="text-sm font-medium text-gray-700">{{ __('Decimal odds') }}</span>
                                    <input
                                        type="number"
                                        inputmode="decimal"
                                        min="1.01"
                                        step="0.01"
                                        value="2.40"
                                        data-input="odds"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                    <span class="text-xs text-gray-500">{{ __('Lower odds mean higher implied probability.') }}</span>
                                </label>

                                <label class="space-y-1">
                                    <span class="text-sm font-medium text-gray-700">{{ __('Stake') }}</span>
                                    <div class="relative mt-1">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">{{ $currencySymbol }}</span>
                                        <input
                                            type="number"
                                            inputmode="decimal"
                                            min="0"
                                            step="1"
                                            value="25"
                                            data-input="stake"
                                            class="block w-full rounded-md border-gray-300 pl-7 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                    </div>
                                    <span class="text-xs text-gray-500">{{ __('Amount risked on this simulation.') }}</span>
                                </label>

                                <label class="space-y-1">
                                    <span class="text-sm font-medium text-gray-700">{{ __('Bankroll') }}</span>
                                    <div class="relative mt-1">
                                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">{{ $currencySymbol }}</span>
                                        <input
                                            type="number"
                                            inputmode="decimal"
                                            min="0"
                                            step="10"
                                            value="500"
                                            data-input="bankroll"
                                            class="block w-full rounded-md border-gray-300 pl-7 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                    </div>
                                    <span class="text-xs text-gray-500">{{ __('Used to gauge stake sizing as a % of bankroll.') }}</span>
                                </label>

                                <label class="space-y-1">
                                    <span class="text-sm font-medium text-gray-700">{{ __('Number of legs') }}</span>
                                    <input
                                        type="number"
                                        inputmode="numeric"
                                        min="1"
                                        step="1"
                                        value="1"
                                        data-input="legs"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                    <span class="text-xs text-gray-500">{{ __('Approximate a parlay by raising odds by leg count.') }}</span>
                                </label>

                                <label class="space-y-1 sm:col-span-2">
                                    <span class="text-sm font-medium text-gray-700">{{ __('Your estimated win probability (%)') }}</span>
                                    <input
                                        type="number"
                                        inputmode="decimal"
                                        min="0"
                                        max="100"
                                        step="0.5"
                                        value="45"
                                        data-input="winProb"
                                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                    <span class="text-xs text-gray-500">{{ __('Used to estimate expected value. Leave blank to skip EV.') }}</span>
                                </label>
                            </div>

                            <div class="rounded-lg bg-indigo-50 border border-indigo-100 p-4 text-sm text-indigo-900">
                                {{ __('Live results update as you type. Odds are treated as decimal, legs multiply odds (e.g., 2.4 odds with 3 legs → 13.82 total odds).') }}
                            </div>
                        </div>
                    </div>

                    <div class="bg-white shadow sm:rounded-lg">
                        <div class="px-6 py-4 border-b border-gray-200">
                            <h3 class="text-lg font-semibold text-gray-900">{{ __('Results') }}</h3>
                            <p class="text-sm text-gray-500">{{ __('Instant estimates based on your inputs.') }}</p>
                        </div>

                        <div class="p-6 space-y-6">
                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <p class="text-sm text-gray-500">{{ __('Total return (stake + profit)') }}</p>
                                    <p class="text-2xl font-semibold text-gray-900" data-output="totalReturn">$0.00</p>
                                </div>
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <p class="text-sm text-gray-500">{{ __('Projected profit') }}</p>
                                    <p class="text-2xl font-semibold text-emerald-600" data-output="profit">$0.00</p>
                                </div>
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <p class="text-sm text-gray-500">{{ __('ROI') }}</p>
                                    <p class="text-2xl font-semibold text-gray-900" data-output="roi">0.0%</p>
                                </div>
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <p class="text-sm text-gray-500">{{ __('Stake as % of bankroll') }}</p>
                                    <p class="text-2xl font-semibold text-gray-900" data-output="bankrollUse">0.0%</p>
                                    <p class="text-xs text-gray-500 mt-1">{{ __('Smaller than 2-5% is common bankroll discipline.') }}</p>
                                </div>
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <p class="text-sm text-gray-500">{{ __('Implied probability') }}</p>
                                    <p class="text-2xl font-semibold text-gray-900" data-output="impliedProb">0.0%</p>
                                    <p class="text-xs text-gray-500 mt-1">{{ __('Based on decimal odds.') }}</p>
                                </div>
                                <div class="rounded-lg border border-gray-200 p-4">
                                    <p class="text-sm text-gray-500">{{ __('Break-even win rate') }}</p>
                                    <p class="text-2xl font-semibold text-gray-900" data-output="breakEven">0.0%</p>
                                    <p class="text-xs text-gray-500 mt-1">{{ __('Win rate needed to not lose money over time.') }}</p>
                                </div>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="rounded-lg border border-gray-200 p-4 bg-slate-50">
                                    <p class="text-sm text-gray-600 mb-2">{{ __('Combined odds') }}</p>
                                    <p class="text-xl font-semibold text-gray-900" data-output="combinedOdds">0.00</p>
                                    <p class="text-sm text-gray-500 mt-1">{{ __('Odds raised by the number of legs.') }}</p>
                                </div>
                                <div class="rounded-lg border border-gray-200 p-4 bg-slate-50">
                                    <p class="text-sm text-gray-600 mb-2">{{ __('Expected value') }}</p>
                                    <p class="text-xl font-semibold text-gray-900" data-output="expectedValue">—</p>
                                    <p class="text-sm text-gray-500 mt-1">{{ __('Uses your estimated win probability; leave blank to omit.') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="bg-white shadow sm:rounded-lg p-5">
                        <h4 class="text-base font-semibold text-gray-900">{{ __('Scenario summary') }}</h4>
                        <dl class="mt-4 space-y-3">
                            <div class="flex items-center justify-between">
                                <dt class="text-sm text-gray-600">{{ __('Stake') }}</dt>
                                <dd class="text-sm font-semibold text-gray-900" data-output="stakeSummary">$0.00</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-sm text-gray-600">{{ __('Bankroll') }}</dt>
                                <dd class="text-sm font-semibold text-gray-900" data-output="bankrollSummary">$0.00</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-sm text-gray-600">{{ __('Total odds') }}</dt>
                                <dd class="text-sm font-semibold text-gray-900" data-output="oddsSummary">0.00</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-sm text-gray-600">{{ __('Potential return') }}</dt>
                                <dd class="text-sm font-semibold text-gray-900" data-output="returnSummary">$0.00</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="text-sm text-gray-600">{{ __('Potential profit') }}</dt>
                                <dd class="text-sm font-semibold text-emerald-600" data-output="profitSummary">$0.00</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-lg bg-slate-900 text-white shadow sm:rounded-lg p-5 space-y-3">
                        <h4 class="text-base font-semibold">{{ __('Sizing tips') }}</h4>
                        <ul class="space-y-2 text-sm text-slate-100/90">
                            <li>{{ __('Keep stake under 2-5% of bankroll for longevity.') }}</li>
                            <li>{{ __('Higher legs boost payout but raise required win rate.') }}</li>
                            <li>{{ __('Compare your estimated win % against the break-even rate.') }}</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const root = document.querySelector('[data-currency]');
            const currency = root?.dataset.currency || 'USD';
            const locale = root?.dataset.locale || 'en';

            const inputs = {
                odds: document.querySelector('[data-input="odds"]'),
                stake: document.querySelector('[data-input="stake"]'),
                bankroll: document.querySelector('[data-input="bankroll"]'),
                legs: document.querySelector('[data-input="legs"]'),
                winProb: document.querySelector('[data-input="winProb"]'),
            };

            const outputs = {
                totalReturn: document.querySelector('[data-output="totalReturn"]'),
                profit: document.querySelector('[data-output="profit"]'),
                roi: document.querySelector('[data-output="roi"]'),
                bankrollUse: document.querySelector('[data-output="bankrollUse"]'),
                impliedProb: document.querySelector('[data-output="impliedProb"]'),
                breakEven: document.querySelector('[data-output="breakEven"]'),
                combinedOdds: document.querySelector('[data-output="combinedOdds"]'),
                expectedValue: document.querySelector('[data-output="expectedValue"]'),
                stakeSummary: document.querySelector('[data-output="stakeSummary"]'),
                bankrollSummary: document.querySelector('[data-output="bankrollSummary"]'),
                oddsSummary: document.querySelector('[data-output="oddsSummary"]'),
                returnSummary: document.querySelector('[data-output="returnSummary"]'),
                profitSummary: document.querySelector('[data-output="profitSummary"]'),
            };

            const currencyFormatter = new Intl.NumberFormat(locale, {
                style: 'currency',
                currency,
                maximumFractionDigits: 2,
            });

            const formatCurrency = (value) => {
                if (!Number.isFinite(value)) return currencyFormatter.format(0);
                return currencyFormatter.format(value);
            };

            const formatPercent = (value) => {
                if (!Number.isFinite(value)) return '0.0%';
                return `${value.toFixed(1)}%`;
            };

            const update = () => {
                const odds = Math.max(1.01, parseFloat(inputs.odds.value) || 0);
                const stake = Math.max(0, parseFloat(inputs.stake.value) || 0);
                const bankroll = Math.max(0, parseFloat(inputs.bankroll.value) || 0);
                const legs = Math.max(1, Math.round(parseFloat(inputs.legs.value) || 1));
                const winProbRaw = parseFloat(inputs.winProb.value);
                const winProb = Number.isFinite(winProbRaw) ? Math.min(Math.max(winProbRaw, 0), 100) : null;

                const combinedOdds = Math.pow(odds, legs);
                const totalReturn = stake * combinedOdds;
                const profit = Math.max(0, totalReturn - stake);
                const impliedProb = (1 / odds) * 100;
                const breakEven = (1 / combinedOdds) * 100;
                const roi = stake > 0 ? (profit / stake) * 100 : 0;
                const bankrollUse = bankroll > 0 ? (stake / bankroll) * 100 : 0;
                const expectedValue = winProb === null ? null : ((winProb / 100) * totalReturn) - stake;

                outputs.totalReturn.textContent = formatCurrency(totalReturn);
                outputs.profit.textContent = formatCurrency(profit);
                outputs.roi.textContent = formatPercent(roi);
                outputs.bankrollUse.textContent = bankroll > 0 ? formatPercent(bankrollUse) : '—';
                outputs.impliedProb.textContent = formatPercent(impliedProb);
                outputs.breakEven.textContent = formatPercent(breakEven);
                outputs.combinedOdds.textContent = combinedOdds.toFixed(2);
                outputs.expectedValue.textContent = expectedValue === null ? '—' : formatCurrency(expectedValue);

                outputs.stakeSummary.textContent = formatCurrency(stake);
                outputs.bankrollSummary.textContent = bankroll > 0 ? formatCurrency(bankroll) : '—';
                outputs.oddsSummary.textContent = combinedOdds.toFixed(2);
                outputs.returnSummary.textContent = formatCurrency(totalReturn);
                outputs.profitSummary.textContent = formatCurrency(profit);
            };

            Object.values(inputs).forEach((input) => {
                input.addEventListener('input', update);
                input.addEventListener('change', update);
            });

            update();
        });
    </script>
</x-app-layout>

