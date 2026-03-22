<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Bankroll & Staking') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status') === 'bankroll-updated')
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">
                    {{ __('Bankroll settings saved') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white shadow sm:rounded-lg p-6 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">{{ __('Configure bankroll') }}</h3>
                            <p class="mt-1 text-sm text-gray-600">
                                {{ __('Set your bankroll, stake method, and guardrails to guide safer betting.') }}
                            </p>
                        </div>
                        <p class="text-xs text-gray-500">{{ __('Values are private to your account.') }}</p>
                    </div>

                    <form method="POST" action="{{ route('bankroll.store') }}" class="space-y-5">
                        @csrf

                        <div class="space-y-2">
                            <x-input-label for="bankroll_amount" :value="__('Total bankroll')" />
                            <x-text-input
                                id="bankroll_amount"
                                type="number"
                                name="bankroll_amount"
                                step="0.01"
                                min="0"
                                class="block w-full"
                                :value="old('bankroll_amount', $settings['bankroll_amount'] ?? '')"
                            />
                            <p class="text-xs text-gray-500">{{ __('Base amount used to size stakes and exposure limits.') }}</p>
                            <x-input-error :messages="$errors->get('bankroll_amount')" />
                        </div>

                        @php
                            $stakeMethod = old('stake_method', ($settings['use_kelly'] ?? false) ? 'kelly' : 'flat');
                        @endphp
                        <div class="space-y-3">
                            <x-input-label :value="__('Stake method')" />
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <label class="flex items-start gap-3 rounded border p-3 @if($stakeMethod === 'flat') border-indigo-500 bg-indigo-50 @else border-gray-200 @endif">
                                    <input
                                        type="radio"
                                        name="stake_method"
                                        value="flat"
                                        class="mt-1 h-4 w-4 text-indigo-600 focus:ring-indigo-500"
                                        @checked($stakeMethod === 'flat')
                                    />
                                    <div class="space-y-1">
                                        <div class="text-sm font-medium text-gray-900">{{ __('Flat percent') }}</div>
                                        <p class="text-xs text-gray-600">{{ __('Stake a fixed % of bankroll per bet.') }}</p>
                                    </div>
                                </label>
                                <label class="flex items-start gap-3 rounded border p-3 @if($stakeMethod === 'kelly') border-indigo-500 bg-indigo-50 @else border-gray-200 @endif">
                                    <input
                                        type="radio"
                                        name="stake_method"
                                        value="kelly"
                                        class="mt-1 h-4 w-4 text-indigo-600 focus:ring-indigo-500"
                                        @checked($stakeMethod === 'kelly')
                                    />
                                    <div class="space-y-1">
                                        <div class="text-sm font-medium text-gray-900">{{ __('Kelly-lite') }}</div>
                                        <p class="text-xs text-gray-600">{{ __('Use edge-driven sizing with a safety fraction.') }}</p>
                                    </div>
                                </label>
                            </div>
                            <x-input-error :messages="$errors->get('stake_method')" />
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <x-input-label for="flat_percent" :value="__('Flat % per bet')" />
                                <x-help-tooltip :content="__('Common range is 1–3% per wager. Higher % increases swing and drawdown risk.')" />
                            </div>
                                <x-text-input
                                    id="flat_percent"
                                    type="number"
                                    name="flat_percent"
                                    step="0.1"
                                    min="0"
                                    max="50"
                                    class="block w-full"
                                    :value="old('flat_percent', $settings['flat_percent'] ?? 1.0)"
                                />
                                <p class="text-xs text-gray-500">{{ __('Example: 1-3% per bet.') }}</p>
                                <x-input-error :messages="$errors->get('flat_percent')" />
                            </div>
                            <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <x-input-label for="kelly_fraction" :value="__('Kelly fraction')" />
                                <x-help-tooltip :content="__('Kelly scales stake to edge. Using 0.5 (half-Kelly) reduces volatility and drawdown risk.')" />
                            </div>
                                <x-text-input
                                    id="kelly_fraction"
                                    type="number"
                                    name="kelly_fraction"
                                    step="0.05"
                                    min="0"
                                    max="1"
                                    class="block w-full"
                                    :value="old('kelly_fraction', $settings['kelly_fraction'] ?? 0.5)"
                                />
                                <p class="text-xs text-gray-500">{{ __('0.5 = half Kelly, caps risk. Applies when Kelly is selected.') }}</p>
                                <x-input-error :messages="$errors->get('kelly_fraction')" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <x-input-label for="daily_loss_limit" :value="__('Daily loss limit')" />
                                <x-help-tooltip :content="__('Soft stop-loss for the day. When hit, cut volume to protect bankroll.')" />
                            </div>
                                <x-text-input
                                    id="daily_loss_limit"
                                    type="number"
                                    name="daily_loss_limit"
                                    step="0.01"
                                    min="0"
                                    class="block w-full"
                                    :value="old('daily_loss_limit', $settings['daily_loss_limit'] ?? '')"
                                />
                                <p class="text-xs text-gray-500">{{ __('Stop-loss level for today; we’ll flag when reached.') }}</p>
                                <x-input-error :messages="$errors->get('daily_loss_limit')" />
                            </div>
                            <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <x-input-label for="exposure_limit_pct" :value="__('Exposure limit (%)')" />
                                <x-help-tooltip :content="__('Alerts when open bets on one team/market exceed this % of bankroll to avoid correlation blowups.')" />
                            </div>
                                <x-text-input
                                    id="exposure_limit_pct"
                                    type="number"
                                    name="exposure_limit_pct"
                                    step="0.5"
                                    min="1"
                                    max="100"
                                    class="block w-full"
                                    :value="old('exposure_limit_pct', $settings['exposure_limit_pct'] ?? 15)"
                                />
                                <p class="text-xs text-gray-500">{{ __('Warn when a team/league/day holds more than this % of bankroll in open bets.') }}</p>
                                <x-input-error :messages="$errors->get('exposure_limit_pct')" />
                            </div>
                        </div>

                        <div class="flex items-center gap-3">
                            <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                {{ __('Save settings') }}
                            </button>
                            <span class="text-sm text-gray-500">{{ __('Applies to sizing suggestions immediately.') }}</span>
                        </div>
                    </form>
                </div>

                <div class="bg-white shadow sm:rounded-lg p-6 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">{{ __('Stake suggestions') }}</h3>
                            <p class="text-sm text-gray-600">{{ __('Based on your bankroll and recent performance.') }}</p>
                        </div>
                        <div class="text-xs text-gray-500">
                            @if(($suggestions['bankroll'] ?? 0) > 0)
                                {{ __('Bankroll:') }} {{ number_format($suggestions['bankroll'], 2) }}
                            @endif
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="rounded border border-gray-200 p-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-semibold text-gray-800">{{ __('Flat % sizing') }}</p>
                                    <p class="text-xs text-gray-500">{{ __('Fixed percent of bankroll per wager.') }}</p>
                                </div>
                                @if(($suggestions['flat']['stake'] ?? null) !== null)
                                    <div class="text-right">
                                        <div class="text-lg font-semibold text-gray-900">{{ number_format($suggestions['flat']['stake'], 2) }}</div>
                                        <p class="text-xs text-gray-500">{{ ($suggestions['flat']['percent'] ?? 0) }}% {{ __('of bankroll') }}</p>
                                    </div>
                                @else
                                    <p class="text-xs text-gray-500">{{ __('Enter a bankroll and percent to see a suggestion.') }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="rounded border border-gray-200 p-3">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-semibold text-gray-800">{{ __('Kelly-lite sizing') }}</p>
                                    <p class="text-xs text-gray-500">
                                        {{ __('Uses your recent win rate and odds to estimate an edge, then applies your Kelly fraction.') }}
                                    </p>
                                </div>
                                @if(($suggestions['kelly']['stake'] ?? null) !== null)
                                    <div class="text-right">
                                        <div class="text-lg font-semibold text-gray-900">{{ number_format($suggestions['kelly']['stake'], 2) }}</div>
                                        <p class="text-xs text-gray-500">
                                            {{ __('Edge') }}: {{ number_format(($suggestions['kelly']['edge'] ?? 0) * 100, 2) }}% ·
                                            {{ __('Kelly') }}: {{ number_format($suggestions['kelly']['full_kelly_percent'] ?? 0, 2) }}% {{ __('of bankroll') }}
                                        </p>
                                    </div>
                                @else
                                    <p class="text-xs text-gray-500">{{ __('We need at least a few settled bets with odds to estimate Kelly sizing.') }}</p>
                                @endif
                            </div>
                            @if(($suggestions['kelly']['win_rate'] ?? null) !== null)
                                <p class="mt-2 text-xs text-gray-500">
                                    {{ __('Recent win rate') }}: {{ number_format(($suggestions['kelly']['win_rate'] ?? 0) * 100, 1) }}%
                                    @if(($suggestions['kelly']['avg_odds'] ?? null) !== null)
                                        · {{ __('Avg odds') }}: {{ number_format($suggestions['kelly']['avg_odds'], 2) }}
                                    @endif
                                </p>
                            @endif
                        </div>

                        <div class="rounded border border-amber-200 bg-amber-50 p-3">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold text-amber-900">{{ __('Daily loss guardrail') }}</p>
                                @if(($suggestions['daily_loss_limit'] ?? null) !== null)
                                    <p class="text-xs text-amber-900">
                                        {{ __('Limit') }}: {{ number_format($suggestions['daily_loss_limit'], 2) }}
                                    </p>
                                @endif
                            </div>
                            @if(($suggestions['daily_loss_limit'] ?? null) === null)
                                <p class="text-xs text-amber-900">{{ __('Set a daily loss limit to get alerts when you’re close to it.') }}</p>
                            @else
                                <p class="text-xs text-amber-900">
                                    {{ __('Loss today') }}: {{ number_format($suggestions['daily_loss'] ?? 0, 2) }}
                                    @if(($suggestions['daily_loss_limit'] ?? 0) > 0)
                                        · {{ __('Remaining') }}: {{ number_format(max(($suggestions['daily_loss_limit'] ?? 0) - ($suggestions['daily_loss'] ?? 0), 0), 2) }}
                                    @endif
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

                <div class="bg-white shadow sm:rounded-lg p-6 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Exposure warnings') }}</h3>
                        <p class="text-sm text-gray-600">
                            {{ __('We scan your open bets for concentration by league, selection, and day using your exposure limit.') }}
                        </p>
                    </div>
                    <div class="text-xs text-gray-500">
                        {{ __('Limit') }}: {{ number_format($exposures['threshold'] ?? 0, 1) }}% {{ __('per bucket') }}
                    </div>
                </div>

                @if(($exposures['bankroll'] ?? 0) <= 0)
                    <p class="text-sm text-gray-600">{{ __('Set a bankroll to see exposure percentages.') }}</p>
                @elseif(($pendingCount ?? 0) === 0)
                    <p class="text-sm text-gray-600">{{ __('No open bets right now—great discipline!') }}</p>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @foreach ([
                            'by_league' => __('By league'),
                            'by_selection' => __('By selection'),
                            'by_day' => __('By day'),
                        ] as $key => $label)
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <p class="text-sm font-semibold text-gray-800">{{ $label }}</p>
                                    <p class="text-xs text-gray-500">{{ __('Top exposures') }}</p>
                                </div>
                                <div class="border border-gray-200 rounded">
                                    @php
                                        $rows = $exposures[$key] ?? [];
                                    @endphp
                                    @if(empty($rows))
                                        <p class="p-3 text-xs text-gray-500">{{ __('No exposure found.') }}</p>
                                    @else
                                        <ul class="divide-y divide-gray-200">
                                            @foreach ($rows as $row)
                                                <li class="p-3 flex items-start justify-between gap-2 @if($row['over_limit']) bg-rose-50 @endif">
                                                    <div>
                                                        <p class="text-sm font-medium text-gray-900">{{ $row['label'] }}</p>
                                                        <p class="text-xs text-gray-500">
                                                            {{ __('Stake') }}: {{ number_format($row['stake'], 2) }}
                                                        </p>
                                                    </div>
                                                    <div class="text-right">
                                                        <p class="text-sm font-semibold @if($row['over_limit']) text-rose-700 @else text-gray-800 @endif">
                                                            {{ number_format($row['percent_of_bankroll'] ?? 0, 2) }}%
                                                        </p>
                                                        <p class="text-xs @if($row['over_limit']) text-rose-700 @else text-gray-500 @endif">
                                                            @if($row['over_limit'])
                                                                {{ __('Over limit — consider reducing.') }}
                                                            @else
                                                                {{ __('Within limit') }}
                                                            @endif
                                                        </p>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>

