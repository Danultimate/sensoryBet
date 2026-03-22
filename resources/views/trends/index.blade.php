<x-dashboard-layout>
    <div class="space-y-8">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm text-slate-500">{{ __('Visualize your performance') }}</p>
                <h1 class="text-2xl font-semibold text-slate-900">{{ __('Trends') }}</h1>
            </div>
            <div class="text-sm text-slate-500">{{ __('Bets loaded') }}: {{ $betCount }}</div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-section-card :title="__('Cumulative profit')">
                @if(!empty($cumulative['labels']))
                    <div class="text-xs text-slate-500 mb-2">{{ __('Points') }}: {{ count($cumulative['labels']) }}</div>
                    <canvas id="trendCumulative"></canvas>
                @else
                    <p class="text-sm text-slate-500">{{ __('No data yet.') }}</p>
                @endif
            </x-section-card>
            <x-section-card :title="__('Rolling 30-day hit rate & ROI')">
                @if(!empty($rolling['labels']))
                    <div class="text-xs text-slate-500 mb-2">{{ __('Points') }}: {{ count($rolling['labels']) }}</div>
                    <canvas id="trendRolling"></canvas>
                @else
                    <p class="text-sm text-slate-500">{{ __('No data yet.') }}</p>
                @endif
            </x-section-card>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-section-card :title="__('Profit by provider')">
                @if(!empty($byProvider['labels']))
                    <div class="text-xs text-slate-500 mb-2">{{ __('Items') }}: {{ count($byProvider['labels']) }}</div>
                    <canvas id="trendProvider"></canvas>
                @else
                    <p class="text-sm text-slate-500">{{ __('No provider data.') }}</p>
                @endif
            </x-section-card>
            <x-section-card :title="__('Profit by market')">
                @if(!empty($byMarket['labels']))
                    <div class="text-xs text-slate-500 mb-2">{{ __('Items') }}: {{ count($byMarket['labels']) }}</div>
                    <canvas id="trendMarket"></canvas>
                @else
                    <p class="text-sm text-slate-500">{{ __('No market data.') }}</p>
                @endif
            </x-section-card>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-section-card :title="__('Profit by odds bucket')">
                @if(!empty($byOddsBucket['labels']))
                    <div class="text-xs text-slate-500 mb-2">{{ __('Items') }}: {{ count($byOddsBucket['labels']) }}</div>
                    <canvas id="trendOddsBucket"></canvas>
                @else
                    <p class="text-sm text-slate-500">{{ __('No odds data.') }}</p>
                @endif
            </x-section-card>
            <x-section-card :title="__('Odds distribution')">
                @if(!empty($oddsDistribution['labels']))
                    <div class="text-xs text-slate-500 mb-2">{{ __('Items') }}: {{ count($oddsDistribution['labels']) }}</div>
                    <canvas id="trendOddsDistribution"></canvas>
                @else
                    <p class="text-sm text-slate-500">{{ __('No odds data.') }}</p>
                @endif
            </x-section-card>
        </div>

        <div class="grid gap-6">
            <x-section-card :title="__('Stakes by weekday and hour')">
                @if(!empty($stakesByTime['labels']))
                    <div class="text-xs text-slate-500 mb-2">{{ __('Weekdays') }}: {{ count($stakesByTime['labels']) }}, {{ __('Hours') }}: {{ count($stakesByTime['hours'] ?? []) }}</div>
                    <canvas id="trendStakesTime"></canvas>
                @else
                    <p class="text-sm text-slate-500">{{ __('No stakes data.') }}</p>
                @endif
            </x-section-card>
        </div>
    </div>
</x-dashboard-layout>

<script>
    const currencySymbol = {!! json_encode($currencySymbol ?? '$') !!};

    const palette = {
        primary: '#6366f1',
        primaryFill: 'rgba(99, 102, 241, 0.15)',
        emerald: '#10b981',
        rose: '#ef4444',
        slate: '#0f172a',
        amber: '#f59e0b',
        sky: '#0ea5e9',
    };

    const t = {!! json_encode([
        'unableRender' => __('Unable to render chart (check data)'),
        'cumulativeProfit' => __('Cumulative Profit'),
        'hitRatePct' => __('Hit rate (%)'),
        'roiPct' => __('ROI (%)'),
        'profit' => __('Profit'),
        'stake' => __('Stake'),
        'count' => __('Count'),
    ]) !!};

    const renderOrMessage = (id, renderer) => {
        const el = document.getElementById(id);
        if (!el) return;
        try {
            renderer(el);
        } catch (e) {
            console.error('Chart render failed', id, e);
            el.replaceWith(Object.assign(document.createElement('p'), {
                className: 'text-sm text-slate-500',
                innerText: t.unableRender,
            }));
        }
    };

    const makeLine = (id, labels, datasets) => renderOrMessage(id, (el) => {
        if (!window.Chart || !labels?.length) return;
        new Chart(el, {
            type: 'line',
            data: { labels, datasets },
            options: {
                responsive: true,
                scales: { x: { ticks: { maxTicksLimit: 8 } } },
                plugins: { legend: { display: true } },
            },
        });
    });

    const makeBar = (id, labels, datasets, moneyAxis = true) => renderOrMessage(id, (el) => {
        if (!window.Chart || !labels?.length) return;
        new Chart(el, {
            type: 'bar',
            data: { labels, datasets },
            options: {
                responsive: true,
                plugins: { legend: { display: true } },
                scales: {
                    x: { stacked: false },
                    y: moneyAxis ? { ticks: { callback: (v) => currencySymbol + v } } : {},
                },
            },
        });
    });

    const initCharts = () => {
        if (!window.Chart) {
            console.warn('Chart.js not available');
            return;
        }

        const cumulative = {!! json_encode($cumulative) !!};
        const rolling = {!! json_encode($rolling) !!};
        const byProvider = {!! json_encode($byProvider) !!};
        const byMarket = {!! json_encode($byMarket) !!};
        const oddsBucket = {!! json_encode($byOddsBucket) !!};
        const oddsDist = {!! json_encode($oddsDistribution) !!};
        const stakesTime = {!! json_encode($stakesByTime) !!};

        console.log('trends debug data', {
            betCount: {{ (int) ($betCount ?? 0) }},
            cumulative,
            rolling,
            byProvider,
            byMarket,
            oddsBucket,
            oddsDist,
            stakesTime,
        });

        console.log('chart datasets counts', {
            cumulative: cumulative?.labels?.length,
            rolling: rolling?.labels?.length,
            byProvider: byProvider?.labels?.length,
            byMarket: byMarket?.labels?.length,
            oddsBucket: oddsBucket?.labels?.length,
            oddsDist: oddsDist?.labels?.length,
            stakesTimeLabels: stakesTime?.labels?.length,
            stakesTimeHours: stakesTime?.hours?.length,
        });

        if (cumulative.labels?.length) {
            makeLine('trendCumulative', cumulative.labels, [{
                label: t.cumulativeProfit,
                data: cumulative.data,
                borderColor: palette.primary,
                backgroundColor: palette.primaryFill,
                tension: 0.25,
                fill: true,
            }]);
        }

        if (rolling.labels?.length) {
            makeLine('trendRolling', rolling.labels, [
                { label: t.hitRatePct, data: rolling.hit, borderColor: palette.sky, backgroundColor: palette.sky, tension: 0.25, fill: false },
                { label: t.roiPct, data: rolling.roi, borderColor: palette.emerald, backgroundColor: palette.emerald, tension: 0.25, fill: false },
            ]);
        }

        if (byProvider.labels?.length) {
            makeBar('trendProvider', byProvider.labels, [
                { label: t.profit, data: byProvider.profit, backgroundColor: palette.primary },
                { label: t.stake, data: byProvider.stake, backgroundColor: palette.slate },
            ]);
        }

        if (byMarket.labels?.length) {
            makeBar('trendMarket', byMarket.labels, [
                { label: t.profit, data: byMarket.profit, backgroundColor: palette.primary },
                { label: t.stake, data: byMarket.stake, backgroundColor: palette.slate },
            ]);
        }

        if (oddsBucket.labels?.length) {
            makeBar('trendOddsBucket', oddsBucket.labels, [
                { label: t.profit, data: oddsBucket.profit, backgroundColor: palette.primary },
                { label: t.count, data: oddsBucket.count, backgroundColor: palette.amber },
            ]);
        }

        if (oddsDist.labels?.length) {
            makeBar('trendOddsDistribution', oddsDist.labels, [
                { label: t.count, data: oddsDist.counts, backgroundColor: palette.sky },
            ], false);
        }

        const stakesEl = document.getElementById('trendStakesTime');
        if (stakesEl && stakesTime.labels?.length && stakesTime.hours?.length) {
            const datasets = stakesByHourDatasets(stakesTime.hours, stakesTime.datasets);
            new Chart(stakesEl, {
                type: 'bar',
                data: { labels: stakesTime.labels, datasets },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { x: { stacked: true }, y: { stacked: true, ticks: { callback: (v) => currencySymbol + v } } },
                },
            });
        }
    };

    const waitForChartAndInit = (retries = 20) => {
        if (window.Chart) {
            initCharts();
            return;
        }
        if (retries <= 0) {
            console.error('Chart.js failed to load');
            return;
        }
        setTimeout(() => waitForChartAndInit(retries - 1), 100);
    };

    window.addEventListener('DOMContentLoaded', () => {
        waitForChartAndInit();
    });

    function stakesByHourDatasets(hours, matrixByHour) {
        return hours.map((hour, idx) => ({
            label: `H${hour}`,
            data: matrixByHour[idx],
            backgroundColor: `rgba(99, 102, 241, ${0.05 + (idx % 10) * 0.05})`,
            borderWidth: 0,
        }));
    }
</script>
