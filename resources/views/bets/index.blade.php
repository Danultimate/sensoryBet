<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Bets') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow sm:rounded-lg p-6">
                <div class="flex flex-wrap items-center gap-4 justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">{{ __('Filters') }}</h3>
                        <p class="text-sm text-gray-500">{{ __('Adjust filters to analyze historical bets.') }}</p>
                    </div>
                    <a
                        href="{{ route('bets.export', request()->query()) }}"
                        class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        {{ __('Export CSV') }}
                    </a>
                </div>

                <form method="GET" class="mt-4 grid gap-3 md:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">{{ __('Date from') }}</label>
                        <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">{{ __('Date to') }}</label>
                        <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">{{ __('Sport') }}</label>
                        <input type="text" name="sport" value="{{ $filters['sport'] }}" placeholder="e.g., Football" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">{{ __('League') }}</label>
                        <input type="text" name="league" value="{{ $filters['league'] }}" placeholder="e.g., Premier League" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">{{ __('Market') }}</label>
                        <input type="text" name="market" value="{{ $filters['market'] }}" placeholder="e.g., Moneyline" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">{{ __('Provider') }}</label>
                        <input type="text" name="provider" value="{{ $filters['provider'] }}" placeholder="e.g., bet365" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">{{ __('Result') }}</label>
                        <select name="result" class="mt-1 block w-full rounded-lg border-slate-300 bg-white text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Any') }}</option>
                            @foreach (['won', 'lost', 'pending', 'void', 'cashout'] as $res)
                                <option value="{{ $res }}" @selected($filters['result'] === $res)>{{ ucfirst($res) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">{{ __('Stake min') }}</label>
                        <input type="number" step="0.01" name="min_stake" value="{{ $filters['min_stake'] }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">{{ __('Stake max') }}</label>
                        <input type="number" step="0.01" name="max_stake" value="{{ $filters['max_stake'] }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">{{ __('Odds min') }}</label>
                        <input type="number" step="0.01" name="min_odds" value="{{ $filters['min_odds'] }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700">{{ __('Odds max') }}</label>
                        <input type="number" step="0.01" name="max_odds" value="{{ $filters['max_odds'] }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700">{{ __('Search') }}</label>
                        <input type="text" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Event, selection, or market') }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>
                    <div class="md:col-span-2 flex items-center gap-3">
                        <button type="submit" class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            {{ __('Apply') }}
                        </button>
                        <a href="{{ route('bets.index') }}" class="text-sm text-slate-500 hover:text-slate-700">{{ __('Reset') }}</a>
                    </div>
                </form>
            </div>

            <div class="bg-white shadow sm:rounded-lg p-6 space-y-4">
                <div class="flex flex-wrap items-center gap-4">
                    <div>
                        <p class="text-sm text-slate-600">{{ __('Summary for current filters') }}</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $summary['totalBets'] }} {{ __('bet(s)') }}</p>
                    </div>
                    <div class="flex flex-wrap gap-3 text-sm">
                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1 text-slate-800">
                            {{ __('Stake') }}: {{ number_format($summary['totalStake'], 2) }}
                        </span>
                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1 text-slate-800">
                            {{ __('Profit') }}: {{ number_format($summary['totalProfit'], 2) }}
                        </span>
                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1 text-slate-800">
                            ROI: {{ number_format($summary['roi'] * 100, 2) }}%
                        </span>
                        <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1 text-slate-800">
                            {{ __('Hit rate') }}: {{ number_format($summary['hitRate'] * 100, 1) }}%
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                @php
                                    $sortable = ['placed_at' => 'Date', 'event' => 'Event', 'market' => 'Market', 'selection' => 'Selection', 'stake' => 'Stake', 'odds' => 'Odds', 'result' => 'Result', 'profit' => 'Profit'];
                                    $currentSort = request('sort', 'placed_at');
                                    $currentDir = request('dir', 'desc');
                                @endphp
                                @foreach ($sortable as $field => $label)
                                    @php
                                        $dir = ($currentSort === $field && $currentDir === 'asc') ? 'desc' : 'asc';
                                    @endphp
                                    <th scope="col" class="px-3 py-2 text-left font-semibold text-slate-700">
                                        <a href="{{ route('bets.index', array_merge(request()->query(), ['sort' => $field, 'dir' => $dir])) }}" class="inline-flex items-center gap-1">
                                            {{ __($label) }}
                                            @if ($currentSort === $field)
                                                <span class="text-xs text-slate-500">{{ $currentDir === 'asc' ? '↑' : '↓' }}</span>
                                            @endif
                                        </a>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($bets as $bet)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-3 py-2 whitespace-nowrap text-slate-800">{{ optional($bet->placed_at)->format('Y-m-d H:i') ?? '—' }}</td>
                                    <td class="px-3 py-2 text-slate-800">{{ $bet->event }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $bet->market }}</td>
                                    <td class="px-3 py-2 text-slate-900 font-semibold">{{ $bet->selection }}</td>
                                    <td class="px-3 py-2 text-slate-800">{{ number_format((float) $bet->stake, 2) }}</td>
                                    <td class="px-3 py-2 text-slate-800">{{ number_format((float) $bet->odds, 2) }}</td>
                                    <td class="px-3 py-2 text-slate-800 capitalize">{{ $bet->result }}</td>
                                    <td class="px-3 py-2 text-slate-800 {{ ($bet->profit ?? 0) >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ number_format((float) $bet->profit, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-3 py-4 text-center text-sm text-slate-500">
                                        {{ __('No bets found for these filters.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>
                    {{ $bets->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

