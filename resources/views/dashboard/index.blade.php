<x-dashboard-layout>
    @php
        $currencySymbol = $currencySymbol ?? '$';
        $displayCurrency = $preferredCurrency ?? 'USD';
        $fmtCurrency = fn (float $value) => $currencySymbol . number_format($value, 2);
        $fmtPercent = fn (float $value) => number_format($value * 100, 1) . '%';
        $resultColors = [
            'won' => 'bg-emerald-50 text-emerald-700 ring-emerald-100',
            'lost' => 'bg-rose-50 text-rose-700 ring-rose-100',
            'pending' => 'bg-amber-50 text-amber-700 ring-amber-100',
            'void' => 'bg-slate-100 text-slate-700 ring-slate-200',
            'cashout' => 'bg-blue-50 text-blue-700 ring-blue-100',
        ];
        $access = $access ?? ['live_scores' => true, 'model_insights' => true, 'predictions' => true];
        $subscriptionPlan = $subscriptionPlan ?? 'free';
        $subscriptionStatus = $subscriptionStatus ?? 'inactive';
        $subscriptionInterval = $subscriptionInterval ?? null;
        $planLabel = ucfirst($subscriptionPlan) . ($subscriptionInterval ? ' · ' . ucfirst($subscriptionInterval) : '');
    @endphp

    <div class="space-y-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm text-slate-500">{{ __('Welcome back, :name', ['name' => Auth::user()->name]) }}</p>
                <h1 class="text-2xl font-semibold text-slate-900">{{ __('Betting performance') }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 shadow-sm">
                    <span class="h-2.5 w-2.5 rounded-full {{ $subscriptionPlan === 'elite' ? 'bg-emerald-500' : ($subscriptionPlan === 'pro' ? 'bg-indigo-500' : 'bg-slate-300') }}"></span>
                    {{ __('Plan') }}: {{ $planLabel }} ({{ __($subscriptionStatus) }})
                </span>
                @if ($subscriptionPlan !== 'elite' || ($access['predictions'] ?? false) === false)
                    <button
                        type="button"
                        data-upgrade-trigger
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 text-white px-3 py-2 text-xs font-semibold shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        {{ __('Upgrade') }}
                    </button>
                @endif
                <a href="#upload" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 text-white px-4 py-2 text-sm font-medium shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">{{ __('Import CSV') }}</a>
                <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">{{ __('Profile') }}</a>
            </div>
        </div>

        @php $canLiveScores = $access['live_scores'] ?? false; @endphp
        <div class="relative">
            <x-section-card
                id="live-scores"
                class="border-indigo-100 bg-indigo-50/60"
                :title="__('Latest scores')"
            >
                <div
                    data-live-scores
                    data-live-endpoint="{{ route('dashboard.live-scores') }}"
                    data-live-allowed="{{ $canLiveScores ? '1' : '0' }}"
                    class="space-y-3 {{ $canLiveScores ? '' : 'pointer-events-none blur-[1px]' }}"
                >
                    <div class="flex items-center justify-end gap-2">
                        <button
                            type="button"
                            data-live-prev
                            class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            aria-label="Previous"
                        >
                            ‹
                        </button>
                        <button
                            type="button"
                            data-live-next
                            class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 shadow-sm hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            aria-label="Next"
                        >
                            ›
                        </button>
                    </div>

                    <div class="relative">
                        <div
                            data-live-loader
                            class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3"
                        >
                            <div class="animate-pulse rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="h-4 w-24 rounded bg-slate-200"></div>
                                <div class="mt-3 h-3 w-20 rounded bg-slate-200"></div>
                                <div class="mt-4 grid grid-cols-2 gap-2">
                                    <div class="h-4 w-full rounded bg-slate-200"></div>
                                    <div class="h-4 w-full rounded bg-slate-200"></div>
                                </div>
                            </div>
                            <div class="animate-pulse rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="h-4 w-24 rounded bg-slate-200"></div>
                                <div class="mt-3 h-3 w-20 rounded bg-slate-200"></div>
                                <div class="mt-4 grid grid-cols-2 gap-2">
                                    <div class="h-4 w-full rounded bg-slate-200"></div>
                                    <div class="h-4 w-full rounded bg-slate-200"></div>
                                </div>
                            </div>
                            <div class="animate-pulse rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
                                <div class="h-4 w-24 rounded bg-slate-200"></div>
                                <div class="mt-3 h-3 w-20 rounded bg-slate-200"></div>
                                <div class="mt-4 grid grid-cols-2 gap-2">
                                    <div class="h-4 w-full rounded bg-slate-200"></div>
                                    <div class="h-4 w-full rounded bg-slate-200"></div>
                                </div>
                            </div>
                        </div>

                        <div
                            data-live-empty
                            class="hidden rounded-lg border border-dashed border-slate-200 bg-white p-4 text-sm text-slate-500"
                        >
                            {{ __('No live fixtures right now. Check back soon!') }}
                        </div>

                        <div class="relative">
                            <div
                                data-live-track
                                class="hidden flex gap-3 overflow-hidden scroll-smooth snap-x snap-mandatory"
                            ></div>
                        </div>
                    </div>

                    <p data-live-error class="hidden text-sm text-rose-600"></p>
                </div>
            </x-section-card>

            @unless ($canLiveScores)
                <div class="absolute inset-0 z-10 flex items-center justify-center rounded-2xl border border-indigo-100 bg-white/85 px-6 text-center shadow-inner backdrop-blur-sm">
                    <div class="space-y-2">
                        <p class="text-sm font-semibold text-slate-800">{{ __('Live scores are available on Pro and Elite.') }}</p>
                        <p class="text-xs text-slate-600">{{ __('Upgrade to follow fixtures in real time.') }}</p>
                        <button
                            type="button"
                            data-upgrade-trigger
                            class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        >
                            {{ __('See plans') }}
                        </button>
                    </div>
                </div>
            @endunless
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">
                {{ session('status') === 'preferences-updated' ? __('Preferences saved') : session('status') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
            <x-stat-card :title="__('Total staked')" :value="$fmtCurrency($summary['totalStake'])" :hint="__('Lifetime handle')" />
            <x-stat-card :title="__('Profit / Loss')" :value="$fmtCurrency($summary['totalProfit'])" :badge="$fmtPercent($summary['roi'])" :hint="__('Includes settled bets')" />
            <x-stat-card
                :title="__('ROI')"
                :value="$fmtPercent($summary['roi'])"
                :hint="__('Profit ÷ stake')"
            >
                <x-slot name="meta">
                    <x-help-tooltip :content="__('ROI = profit ÷ stake. Early ROI is noisy; judge after 50–100 settled bets.')" />
                </x-slot>
            </x-stat-card>
            <x-stat-card
                :title="__('Hit rate')"
                :value="$fmtPercent($summary['hitRate'])"
                :hint="$summary['pendingCount'].' '.__('open bet(s) pending')"
            >
                <x-slot name="meta">
                    <x-help-tooltip :content="__('Hit rate alone does not guarantee profit; pair it with odds/implied probability.')" />
                </x-slot>
            </x-stat-card>
        </div>

        @php $canImport = $subscriptionPlan !== 'free'; @endphp
        <div class="grid gap-6 lg:grid-cols-3">
            <x-section-card
                id="upload"
                class="lg:col-span-2"
                :title="__('Import bets')"
                :description="__('Upload CSV exports from bwin, bet365, or William Hill. We normalize fields and keep raw data for future AI insights.')"
            >
                <div class="relative">
                    <form action="{{ route('imports.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 {{ $canImport ? '' : 'pointer-events-none blur-[1px]' }}">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="provider" class="block text-sm font-medium text-slate-700">{{ __('Provider') }}</label>
                            <select id="provider" name="provider" class="mt-2 block w-full rounded-lg border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="bwin">bwin</option>
                                <option value="bet365">bet365</option>
                                <option value="williamhill">William Hill</option>
                                <option value="default">{{ __('Other (CSV with standard columns)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="file" class="block text-sm font-medium text-slate-700">{{ __('CSV file') }}</label>
                            <input
                                required
                                id="file"
                                name="file"
                                type="file"
                                accept=".csv,text/csv"
                                class="mt-2 block w-full rounded-lg border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 file:mr-4 file:rounded-md file:border-0 file:bg-indigo-600 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white file:hover:bg-indigo-500"
                            />
                        </div>
                    </div>
                    <p class="text-sm text-slate-500">{{ __('Expected columns (any order): Date/Placed At, Settled At (optional), Event, Market, Selection, Stake, Odds, Result (Won/Lost/Pending/Void/Cashout), Profit/Return (optional).') }}</p>
                    <div class="flex items-center gap-3">
                        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">{{ __('Upload & process') }}</button>
                        <p class="text-xs text-slate-500">{{ __('Files stay private to your account.') }}</p>
                    </div>
                </form>
                    @unless ($canImport)
                        <div class="absolute inset-0 z-10 flex items-center justify-center rounded-2xl border border-indigo-100 bg-white/85 px-6 text-center shadow-inner backdrop-blur-sm">
                            <div class="space-y-2">
                                <p class="text-sm font-semibold text-slate-800">{{ __('Imports are available on Pro and Elite.') }}</p>
                                <p class="text-xs text-slate-600">{{ __('Upgrade to upload and analyze your bets.') }}</p>
                                <button
                                    type="button"
                                    data-upgrade-trigger
                                    class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                                >
                                    {{ __('See plans') }}
                                </button>
                            </div>
                        </div>
                    @endunless
                </div>
            </x-section-card>

            @php $canInsights = $access['model_insights'] ?? false; $canPredictions = $access['predictions'] ?? false; @endphp
            <div class="relative">
                <x-section-card :title="__('Insights')" :description="__('Heuristics plus model signals (consensus-based).')">
                    <div class="{{ $canInsights ? '' : 'pointer-events-none blur-[1px]' }}">
                        <ul class="space-y-3">
                            @forelse ($insights as $insight)
                                <li class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                                    {{ $insight }}
                                </li>
                            @empty
                                <li class="rounded-lg border border-dashed border-slate-200 px-3 py-2 text-sm text-slate-500">{{ __('Insights will appear once you import bets.') }}</li>
                            @endforelse
                        </ul>

                        <div class="mt-4 border-t border-slate-200 pt-3">
                            <p class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Model signals') }}</p>
                            @if ($canPredictions)
                                <ul class="space-y-2">
                                    @forelse ($mlInsights ?? [] as $insight)
                                        <li class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700">
                                            {{ $insight }}
                                        </li>
                                    @empty
                                        <li class="rounded-lg border border-dashed border-slate-200 px-3 py-2 text-sm text-slate-500">{{ __('Run :command to populate model signals.', ['command' => 'php artisan ml:score']) }}</li>
                                    @endforelse
                                </ul>
                            @else
                                <div class="rounded-lg border border-dashed border-indigo-200 bg-white px-3 py-3 text-sm text-slate-700">
                                    <p class="font-semibold text-slate-900">{{ __('Elite unlocks predictions and model signals.') }}</p>
                                    <p class="text-xs text-slate-600 mt-1">{{ __('Upgrade to see AI-driven probabilities and edges.') }}</p>
                                    <button
                                        type="button"
                                        data-upgrade-trigger
                                        class="mt-3 inline-flex items-center rounded-md bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                                    >
                                        {{ __('Upgrade to Elite') }}
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                </x-section-card>

                @unless ($canInsights)
                    <div class="absolute inset-0 z-10 flex items-center justify-center rounded-2xl border border-indigo-100 bg-white/85 px-6 text-center shadow-inner backdrop-blur-sm">
                        <div class="space-y-2">
                            <p class="text-sm font-semibold text-slate-800">{{ __('Insights are available on Pro and Elite.') }}</p>
                            <p class="text-xs text-slate-600">{{ __('Upgrade to unlock behavioral and model insights.') }}</p>
                            <button
                                type="button"
                                data-upgrade-trigger
                                class="inline-flex items-center justify-center rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            >
                                {{ __('See plans') }}
                            </button>
                        </div>
                    </div>
                @endunless
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <x-section-card class="lg:col-span-2" :title="__('Value watchlist')" :description="__('Track teams/markets and surface value when model probability beats the price.')">
                <div class="flex flex-col gap-4">
                    <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-3 space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold text-slate-600 uppercase tracking-wide">{{ __('Add to watchlist') }}</p>
                            @if(session('watchlist_message'))
                                <span class="text-xs font-semibold text-emerald-700">{{ session('watchlist_message') }}</span>
                            @endif
                            @error('watchlist')
                                <span class="text-xs font-semibold text-rose-600">{{ $message }}</span>
                            @enderror
                        </div>
                        @if(($watchlistEntries['count'] ?? 0) < ($watchlistEntries['limit'] ?? 0))
                            <form method="POST" action="{{ route('watchlist.store') }}" class="grid gap-3 sm:grid-cols-5 items-end">
                                @csrf
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-600">{{ __('Sport key') }}</label>
                                    <select name="sport_key" required class="mt-1 block w-full rounded-lg border-slate-300 bg-white text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @foreach($watchlistSports as $sport)
                                            <option value="{{ $sport }}">{{ $sport }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-600">{{ __('Team or side') }}</label>
                                    <input type="text" name="team" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="{{ __('Boston Celtics') }}" />
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600">{{ __('Min edge') }}</label>
                                    <input type="number" step="0.005" min="0" max="0.5" name="min_edge" value="0.025" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                </div>
                                <div class="sm:col-span-5 flex items-center gap-2">
                                    <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">{{ __('Add') }}</button>
                                    <p class="text-xs text-slate-500">{{ __('Limit: :count / :limit', ['count' => $watchlistEntries['count'] ?? 0, 'limit' => $watchlistEntries['limit'] ?? 0]) }}</p>
                                </div>
                            </form>
                        @else
                            <p class="text-sm text-slate-700">{{ __('Watchlist limit reached for your plan.') }}</p>
                        @endif
                    </div>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-semibold text-slate-600 uppercase tracking-wide">{{ __('Value hits') }}</p>
                            <p class="text-xs text-slate-500">{{ __('Auto-refreshes with latest odds data') }}</p>
                        </div>
                        @forelse($watchlistHits as $hit)
                            <div class="rounded-lg border border-slate-200 bg-white px-3 py-2">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">{{ $hit['team'] ?? '—' }}</p>
                                        <p class="text-xs text-slate-500">
                                            {{ $hit['event'] ?? '—' }}
                                            @if(!empty($hit['commence']))
                                                · {{ __('Starts') }} {{ optional($hit['commence'])->format('M d, H:i') }}
                                            @endif
                                        </p>
                                    </div>
                                    <div class="text-right">
                                        <p class="text-sm font-semibold text-emerald-700">{{ __('Edge') }} {{ number_format(($hit['edge'] ?? 0) * 100, 1) }}%</p>
                                        <p class="text-xs text-slate-500">{{ __('Price') }} {{ $hit['price'] ? number_format((float) $hit['price'], 2) : '—' }} · {{ __('Prob') }} {{ number_format(($hit['prob'] ?? 0) * 100, 1) }}%</p>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">{{ __('No value hits yet. Add a team or wait for odds updates.') }}</p>
                        @endforelse
                    </div>

                    <div>
                        <p class="text-xs font-semibold text-slate-600 uppercase tracking-wide mb-2">{{ __('Watchlist entries') }}</p>
                        <div class="flex flex-wrap gap-2">
                            @forelse($watchlistEntries['entries'] ?? [] as $entry)
                                <span class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3 py-1 text-xs font-semibold text-slate-700">
                                    {{ $entry->team ?? $entry->label ?? __('Entry') }} · {{ $entry->sport_key }}
                                    <form method="POST" action="{{ route('watchlist.destroy', $entry) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-slate-400 hover:text-rose-600" aria-label="{{ __('Remove') }}">×</button>
                                    </form>
                                </span>
                            @empty
                                <p class="text-sm text-slate-500">{{ __('No watchlist entries yet.') }}</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </x-section-card>

            <x-section-card :title="__('Closing line value')" :description="__('Did you beat the market? CLV compares your odds to closing consensus.')">
                @if(($clv['count'] ?? 0) === 0)
                    <p class="text-sm text-slate-500">{{ __('CLV will appear once we can map your bets to events with closing prices.') }}</p>
                @else
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-slate-800">{{ __('Average CLV') }}</p>
                            <p class="text-sm font-semibold {{ ($clv['avg'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ number_format(($clv['avg'] ?? 0) * 100, 2) }}%
                            </p>
                        </div>
                        <p class="text-xs text-slate-500">{{ __('Positive CLV = you beat the close. Negative = market closed better than your price.') }}</p>
                        <div class="flex items-center justify-between mt-3">
                            <p class="text-sm text-slate-700">{{ __('Positive share') }}</p>
                            <p class="text-sm font-semibold {{ ($clv['positive_pct'] ?? 0) >= 0.5 ? 'text-emerald-700' : 'text-amber-700' }}">
                                {{ number_format(($clv['positive_pct'] ?? 0) * 100, 1) }}%
                            </p>
                        </div>
                        <div class="mt-3 space-y-2">
                            <p class="text-xs font-semibold text-slate-600 uppercase tracking-wide">{{ __('Recent mapped bets') }}</p>
                            @foreach($clv['recent'] ?? [] as $point)
                                <div class="rounded-lg border border-slate-200 px-3 py-2">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="text-sm font-semibold text-slate-800">{{ $point['event'] }}</p>
                                            <p class="text-xs text-slate-500">{{ $point['market'] ?? 'h2h' }} · {{ optional($point['placed_at'])->format('M d, H:i') }}</p>
                                        </div>
                                        <p class="text-sm font-semibold {{ ($point['clv'] ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                            {{ number_format(($point['clv'] ?? 0) * 100, 2) }}%
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-section-card>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <x-section-card class="lg:col-span-2" :title="__('Recent bets')" :description="__('Latest 10 bets by placed date.')">
                <div class="overflow-x-auto w-full max-w-full">
                    <table class="min-w-full divide-y divide-slate-200">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">{{ __('Event') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">{{ __('Market') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">{{ __('Stake') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">{{ __('Odds') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">{{ __('Result') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">{{ __('Placed') }}</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-slate-600">{{ __('Profit') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($recentBets as $bet)
                                <tr class="hover:bg-slate-50 hover:bg-opacity-70 transition-colors">
                                    @php $pred = $predictions[$bet->id] ?? null; @endphp
                                    <td class="px-4 py-3 text-sm text-slate-800">
                                        <div class="font-medium">{{ $bet->event ?? '—' }}</div>
                                        <div class="text-xs text-slate-500">
                                            {{ ucfirst($bet->provider) }} · {{ $bet->selection ?? 'N/A' }}
                                            @if(($access['predictions'] ?? false) && $pred && $pred->predicted_win_prob !== null)
                                                <span class="ml-2 inline-flex items-center rounded-full bg-indigo-50 px-2 py-1 text-[11px] font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">
                                                    ML {{ number_format((float) $pred->predicted_win_prob * 100, 1) }}%
                                                    @if($pred->edge !== null)
                                                        · Edge {{ number_format((float) $pred->edge * 100, 1) }}%
                                                    @endif
                                                </span>
                                            @elseif(!($access['predictions'] ?? true))
                                                <span class="ml-2 inline-flex items-center rounded-full bg-slate-100 px-2 py-1 text-[11px] font-semibold text-slate-600 ring-1 ring-inset ring-slate-200">
                                                    {{ __('Upgrade for predictions') }}
                                                </span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-slate-700">{{ $bet->market ?? '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-700">
                                        {{ $fmtCurrency((float) $bet->stake) }}
                                        <span class="text-xs text-slate-500">{{ $displayCurrency }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-slate-700">{{ $bet->odds ? number_format((float) $bet->odds, 2) : '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-slate-700">
                                        @php
                                            $badgeClass = 'inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold ring-1 ring-inset ';
                                            $badgeClass .= data_get($resultColors, $bet->result, 'bg-slate-100 text-slate-700 ring-slate-200');
                                        @endphp
                                        <span class="{{ $badgeClass }}">
                                            {{ __(ucfirst($bet->result)) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-slate-700">
                                        {{ $bet->placed_at?->format('M d, Y H:i') ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3 text-sm font-semibold {{ ($bet->profit ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                        @if($bet->profit !== null)
                                            {{ $fmtCurrency((float) $bet->profit) }}
                                            <span class="text-xs text-slate-500">{{ $displayCurrency }}</span>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-6 text-center text-sm text-slate-500">{{ __('No bets yet. Import a CSV to see your history here.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex justify-between mt-3">
                    <p class="text-sm text-slate-500">{{ __('Latest 10 bets by placed date.') }}</p>
                    <a href="{{ route('bets.index') }}" class="text-sm font-semibold text-indigo-600 hover:text-indigo-500">{{ __('See all') }}</a>
                </div>
            </x-section-card>

            <x-section-card :title="__('Cumulative profit')" :description="__('Running total of profit over time.')">
                @if(!empty($cumulative['labels']))
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <span>{{ __('Points') }}: {{ count($cumulative['labels']) }}</span>
                        <span>{{ __('Last') }}: {{ $currencySymbol }}{{ number_format((float) last($cumulative['data']), 2) }}</span>
                    </div>
                    <canvas id="cumulativeProfitChart" height="200"></canvas>
                    <p class="mt-2 text-xs text-slate-500 flex items-center gap-2">
                        <span>{{ __('Expect variance and drawdowns; consistent stake sizing keeps drawdowns manageable.') }}</span>
                        <x-help-tooltip :content="__('Losing streaks are normal even with edge. Size stakes so 5–10 losses do not threaten your bankroll.')" />
                    </p>
                @else
                    <p class="text-sm text-slate-500">{{ __('No data yet. Import bets to see this chart.') }}</p>
                @endif
            </x-section-card>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-section-card :title="__('New opportunities')" :description="__('High-probability sides in upcoming games (consensus odds).')">
                <div class="space-y-3">
                    @forelse ($opportunities ?? [] as $opp)
                        <div class="rounded-lg border border-slate-200 px-3 py-2">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-semibold text-slate-800">{{ $opp['team'] ?? '—' }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ $opp['event'] ?? '—' }}
                                        @if(!empty($opp['sport']))
                                            · {{ $opp['sport'] }}
                                        @endif
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{ __('Starts :time', ['time' => $opp['commence']?->format('M d, H:i') ?? 'TBD']) }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-semibold text-indigo-700">
                                        {{ number_format(($opp['prob'] ?? 0) * 100, 1) }}% {{ __('win') }}
                                    </p>
                                    <p class="text-xs text-slate-500">
                                        {{ __('Price') }} {{ $opp['price'] ? number_format((float) $opp['price'], 2) : '—' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">{{ __('No upcoming opportunities detected yet. Run odds:ingest to refresh snapshots.') }}</p>
                    @endforelse
                </div>
            </x-section-card>

            <x-section-card :title="__('Market performance')" :description="__('Sort and filter markets by edge, volume, or profit.')">
                <form method="GET" action="{{ route('dashboard') }}" class="mb-4 grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600">{{ __('Sort by') }}</label>
                        <select name="market_sort" class="mt-1 block w-full rounded-lg border-slate-300 bg-white text-slate-900 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="total" @selected(($marketSort ?? 'total') === 'total')>{{ __('Volume') }}</option>
                            <option value="profit" @selected(($marketSort ?? '') === 'profit')>{{ __('Profit') }}</option>
                            <option value="edge" @selected(($marketSort ?? '') === 'edge')>{{ __('Edge (win vs implied)') }}</option>
                            <option value="win_rate" @selected(($marketSort ?? '') === 'win_rate')>{{ __('Win rate') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600">{{ __('Direction') }}</label>
                        <select name="dir" class="mt-1 block w-full rounded-lg border-slate-300 bg-white text-slate-900 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="desc" @selected(($marketDir ?? 'desc') === 'desc')>{{ __('Descending') }}</option>
                            <option value="asc" @selected(($marketDir ?? '') === 'asc')>{{ __('Ascending') }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600">{{ __('Min bets') }}</label>
                        <input type="number" min="0" name="min_bets" value="{{ $minBets ?? 0 }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                    </div>
                    <div class="sm:col-span-3 flex items-center gap-2">
                        <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">{{ __('Apply') }}</button>
                        <a href="{{ route('dashboard') }}" class="text-sm text-slate-500 hover:text-slate-700">{{ __('Reset') }}</a>
                    </div>
                </form>

                @php $marketsTop = $byMarket->take(10); @endphp
                <div class="space-y-3">
                    @if($marketsTop->isNotEmpty())
                        @foreach ($marketsTop as $market)
                            <div class="rounded-lg border border-slate-200 p-3">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">{{ $market->market }}</p>
                                        <p class="text-xs text-slate-500">{{ $market->total }} {{ __('bet(s)') }} · {{ __('Avg odds') }} {{ $market->avg_odds ? number_format((float) $market->avg_odds, 2) : '—' }}</p>
                                    </div>
                                    @php
                                        $profitVal = (float) ($market->profit ?? 0);
                                        $profitClass = $profitVal >= 0 ? 'text-emerald-700' : 'text-rose-700';
                                    @endphp
                                    <div class="text-right">
                                        <p class="text-sm font-semibold {{ $profitClass }}">{{ $fmtCurrency($profitVal) }}</p>
                                        <p class="text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1">
                            {{ __('Win') }} {{ number_format($market->win_rate * 100, 1) }}%
                        </span>
                        {!! $market->implied ? ' · '. __('Implied') .' '.number_format($market->implied * 100, 1).'%' : '' !!}
                        {!! !is_null($market->edge) ? ' · '. __('Edge') .' '.number_format($market->edge * 100, 1).'%' : '' !!}
                        @if(!is_null($market->edge))
                            <x-help-tooltip :content="__('Edge = win rate – implied. Small samples can mislead; look for stable edges across volume.')" />
                        @endif
                                        </p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <p class="text-sm text-slate-500">{{ __('No market breakdown yet.') }}</p>
                    @endif
                </div>
            </x-section-card>
        </div>
    </div>
    <div class="mt-10 text-center text-xs text-slate-400">
        Copyright © 2025 SensoryBet.com
    </div>
</x-dashboard-layout>

<div
    id="cumulative-data"
    class="hidden"
    data-currency="{{ $currencySymbol ?? '$' }}"
    data-labels='@json($cumulative['labels'])'
    data-values='@json($cumulative['data'])'
></div>

<script>
    const cumulativeNode = document.getElementById('cumulative-data');
    const currencySymbol = cumulativeNode?.dataset.currency ?? '$';

    const escapeHtml = (value) => {
        const div = document.createElement('div');
        div.innerText = value ?? '';
        return div.innerHTML;
    };

    const formatTime = (isoString) => {
        if (!isoString) return '';
        try {
            const date = new Date(isoString);
            return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        } catch (e) {
            return '';
        }
    };

    const renderCumulative = () => {
        const chartTarget = document.getElementById('cumulativeProfitChart');
        if (!chartTarget || !window.Chart) return;

        const labels = (() => {
            try {
                return JSON.parse(cumulativeNode?.dataset.labels ?? '[]');
            } catch (e) {
                return [];
            }
        })();
        const data = (() => {
            try {
                return JSON.parse(cumulativeNode?.dataset.values ?? '[]');
            } catch (e) {
                return [];
            }
        })();
        if (!labels.length) {
            console.warn('No cumulative data to render');
            return;
        }

        console.log('Rendering cumulative chart', { points: labels.length, first: data[0], last: data[data.length - 1], hasChart: !!window.Chart });

        new Chart(chartTarget, {
            type: 'line',
            data: {
                labels,
                datasets: [
                    {
                        label: 'Cumulative Profit',
                        data,
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99, 102, 241, 0.15)',
                        tension: 0.25,
                        fill: true,
                    },
                ],
            },
            options: {
                responsive: true,
                scales: {
                    x: { display: true, ticks: { maxTicksLimit: 6 } },
                    y: { display: true, ticks: { callback: (v) => currencySymbol + v } },
                },
                plugins: {
                    legend: { display: true },
                    tooltip: { callbacks: { label: ctx => currencySymbol + ctx.formattedValue } },
                },
            },
        });
    };

    const waitForCumulative = (retries = 20) => {
        if (window.Chart) {
            renderCumulative();
            return;
        }
        if (retries <= 0) {
            console.error('Chart.js failed to load for cumulative');
            return;
        }
        setTimeout(() => waitForCumulative(retries - 1), 100);
    };

    const buildLiveCard = (fixture) => {
        const homeScore = fixture?.home?.score ?? '—';
        const awayScore = fixture?.away?.score ?? '—';
        const startTime = formatTime(fixture?.start_time);

        return `
            <div class="flex items-center justify-between text-xs text-slate-500">
                <span class="font-semibold text-indigo-700">${escapeHtml(fixture?.league || 'Live')}</span>
                <span class="rounded-full bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700">${escapeHtml(fixture?.status || 'FT')}</span>
            </div>
            <div class="mt-3 space-y-2">
                <div class="flex items-center justify-between">
                    <div class="font-semibold text-slate-900">${escapeHtml(fixture?.home?.name || 'Home')}</div>
                    <div class="text-sm font-semibold text-slate-800">${homeScore}</div>
                </div>
                <div class="flex items-center justify-between">
                    <div class="font-semibold text-slate-900">${escapeHtml(fixture?.away?.name || 'Away')}</div>
                    <div class="text-sm font-semibold text-slate-800">${awayScore}</div>
                </div>
            </div>
            <div class="mt-3 flex items-center justify-end text-xs text-slate-500">
                <span>${startTime ? 'Started ' + startTime : ''}</span>
            </div>
        `;
    };

    const initLiveScores = () => {
        const root = document.querySelector('[data-live-scores]');
        if (!root) return;

        const endpoint = root.dataset.liveEndpoint;
        const allowed = root.dataset.liveAllowed === '1';
        if (!allowed) return;
        const track = root.querySelector('[data-live-track]');
        const loader = root.querySelector('[data-live-loader]');
        const empty = root.querySelector('[data-live-empty]');
        const error = root.querySelector('[data-live-error]');
        const prevBtn = root.querySelector('[data-live-prev]');
        const nextBtn = root.querySelector('[data-live-next]');
        let fixtures = [];

        const setLoading = (isLoading) => {
            if (!loader || !track) return;
            loader.classList.toggle('hidden', !isLoading);
            track.classList.toggle('hidden', isLoading);
        };

        const render = () => {
            if (!track) return;
            track.innerHTML = '';

            if (!fixtures.length) {
                track.classList.add('hidden');
                empty?.classList.remove('hidden');
                return;
            }

            empty?.classList.add('hidden');
            track.classList.remove('hidden');

            fixtures.forEach((fixture) => {
                const card = document.createElement('div');
                card.className = 'min-w-[260px] max-w-sm flex-shrink-0 snap-center rounded-lg border border-slate-200 bg-white p-4 shadow-sm';
                card.innerHTML = buildLiveCard(fixture);
                track.appendChild(card);
            });
        };

        const scrollByAmount = (direction = 1) => {
            if (!track) return;
            const amount = track.clientWidth * 0.85;
            track.scrollBy({ left: amount * direction, behavior: 'smooth' });
        };

        prevBtn?.addEventListener('click', () => scrollByAmount(-1));
        nextBtn?.addEventListener('click', () => scrollByAmount(1));

        const fetchLive = async () => {
            if (!endpoint) return;
            setLoading(true);
            error?.classList.add('hidden');

            try {
                const response = await fetch(endpoint, { headers: { Accept: 'application/json' } });
                if (!response.ok) {
                    throw new Error(`Failed to load live scores (${response.status})`);
                }
                const json = await response.json();
                fixtures = Array.isArray(json?.data) ? json.data : [];
                render();
            } catch (e) {
                console.error('Live scores fetch failed', e);
                fixtures = [];
                error?.classList.remove('hidden');
                if (error) {
                    error.textContent = 'Unable to refresh live scores right now.';
                }
                render();
            } finally {
                setLoading(false);
            }
        };

        fetchLive();
    };

    const wireUpgradeTriggers = () => {
        document.querySelectorAll('[data-upgrade-trigger]').forEach((btn) => {
            btn.addEventListener('click', () => {
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'upgrade-modal' }));
            });
        });
    };

    window.addEventListener('DOMContentLoaded', () => {
        waitForCumulative();
        initLiveScores();
        wireUpgradeTriggers();
    });
</script>