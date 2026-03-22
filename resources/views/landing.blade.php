<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans bg-gray-50 text-slate-900 antialiased">
        <div class="relative min-h-screen overflow-hidden bg-gradient-to-br from-indigo-600 via-purple-600 to-sky-500">
            <div class="absolute inset-0 bg-[radial-gradient(circle_at_10%_20%,rgba(255,255,255,0.16),transparent_25%),radial-gradient(circle_at_80%_0%,rgba(255,255,255,0.12),transparent_20%),radial-gradient(circle_at_50%_60%,rgba(15,23,42,0.18),transparent_35%)]"></div>

            <div class="relative max-w-6xl mx-auto px-6 sm:px-10 py-8 sm:py-12">
                <header class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 text-white">
                        <a href="{{ url('/') }}" class="flex items-center gap-2">
                            <x-application-logo class="h-10 w-auto fill-current text-white drop-shadow-sm" />
                        </a>
                    </div>

                    @if (Route::has('login'))
                        <div class="flex items-center gap-3 text-sm font-medium">
                            @auth
                                <a href="{{ route('dashboard') }}" class="px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold shadow-sm hover:bg-indigo-500 transition">
                                    Dashboard
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="px-4 py-2 rounded-lg text-white border border-white/50 hover:border-white transition">
                                    Log in
                                </a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-lg bg-black text-white shadow-sm hover:bg-slate-900 transition">
                                        Register
                                    </a>
                                @endif
                            @endauth
                        </div>
                    @endif
                </header>

                <main class="mt-12 grid lg:grid-cols-2 gap-10 lg:gap-16 items-center">
                    <div class="space-y-6 text-white">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 ring-1 ring-white/30 text-xs font-semibold uppercase tracking-wide">
                            <span class="h-2 w-2 rounded-full bg-emerald-300"></span>
                            ML-powered insight engine
                        </span>

                        <div class="space-y-4">
                            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-semibold leading-tight drop-shadow-sm">
                                Understand every betting pattern.
                                <br class="hidden sm:block">
                                Predict what happens next.
                            </h1>
                            <p class="text-base sm:text-lg text-slate-100/90 max-w-2xl">
                                Our dashboard blends your data with machine learning to surface hidden behaviors, momentum shifts, and probability forecasts, so you can act with clarity instead of guesswork.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            @auth
                                <a href="{{ route('dashboard') }}" class="px-5 py-3 rounded-lg bg-white text-slate-900 font-semibold shadow-lg shadow-indigo-900/20 hover:translate-y-[-1px] transition">
                                    Get started
                                </a>
                            @else
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}" class="px-5 py-3 rounded-lg bg-black text-white font-semibold shadow-lg shadow-indigo-900/20 hover:translate-y-[-1px] transition">
                                        Get started
                                    </a>
                                @endif
                                <a href="{{ route('login') }}" class="px-5 py-3 rounded-lg border border-white/50 text-white font-semibold hover:border-white transition">
                                    Log in
                                </a>
                            @endauth
                        </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <div class="rounded-xl bg-white/10 ring-1 ring-white/20 p-4 backdrop-blur">
                                <div class="text-sm font-medium text-white/90 mb-2">Behavior signals</div>
                                <p class="text-sm text-white/80">Spot streaks, volatility, and habit loops across users in seconds.</p>
                            </div>
                            <div class="rounded-xl bg-white/10 ring-1 ring-white/20 p-4 backdrop-blur">
                                <div class="text-sm font-medium text-white/90 mb-2">ML predictions</div>
                                <p class="text-sm text-white/80">Forecast risk and opportunity with continuously trained models.</p>
                            </div>
                        </div>
                    </div>

                    <div class="relative">
                        <div class="absolute -inset-6 bg-white/10 blur-3xl rounded-3xl"></div>
                        <div class="relative rounded-3xl bg-white shadow-2xl border border-white/60 overflow-hidden">
                            <div class="px-6 py-5 border-b border-slate-100 bg-gradient-to-r from-indigo-50 via-sky-50 to-white">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-xs uppercase tracking-wide text-slate-500 font-semibold">Prediction snapshot</p>
                                        <h3 class="text-lg font-semibold text-slate-900">Next 7 days</h3>
                                    </div>
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 border border-emerald-200">Stable</span>
                                </div>
                            </div>

                            <div class="p-6 space-y-5">
                                <div class="flex items-center justify-between">
                                    <div class="space-y-1">
                                        <p class="text-sm text-slate-500">Engagement lift</p>
                                        <p class="text-2xl font-semibold text-slate-900">+14.8%</p>
                                    </div>
                                    <div class="text-emerald-600 text-sm font-semibold">Confidence 92%</div>
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div class="rounded-xl border border-slate-100 p-4">
                                        <p class="text-sm text-slate-500">Risk score</p>
                                        <p class="text-xl font-semibold text-slate-900">0.18</p>
                                        <p class="text-xs text-emerald-600 font-semibold mt-1">Low churn risk</p>
                                    </div>
                                    <div class="rounded-xl border border-slate-100 p-4">
                                        <p class="text-sm text-slate-500">Win/Loss trend</p>
                                        <p class="text-xl font-semibold text-slate-900">+6.2%</p>
                                        <p class="text-xs text-amber-600 font-semibold mt-1">Volatility cooling</p>
                                    </div>
                                </div>

                                <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                                    <div class="flex items-center justify-between">
                                        <div class="text-sm font-semibold text-slate-900">Top patterns tracked</div>
                                        <span class="text-xs text-slate-500">Live</span>
                                    </div>
                                    <ul class="mt-3 space-y-2 text-sm text-slate-700">
                                        <li class="flex items-center gap-2">
                                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                            Momentum surges by stake size
                                        </li>
                                        <li class="flex items-center gap-2">
                                            <span class="h-2 w-2 rounded-full bg-sky-500"></span>
                                            Late-session recovery behavior
                                        </li>
                                        <li class="flex items-center gap-2">
                                            <span class="h-2 w-2 rounded-full bg-indigo-500"></span>
                                            Cross-market correlation shifts
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </main>

                <section class="mt-14 grid md:grid-cols-3 gap-4">
                    <div class="rounded-2xl bg-black text-white border border-white/15 p-4 shadow-lg">
                        <p class="text-sm text-white/70">Time to insight</p>
                        <p class="text-2xl font-semibold">Minutes, not weeks</p>
                        <p class="text-sm text-white/80 mt-1">Pre-built dashboards tuned to betting behavior.</p>
                    </div>
                    <div class="rounded-2xl bg-black text-white border border-white/15 p-4 shadow-lg">
                        <p class="text-sm text-white/70">Signal coverage</p>
                        <p class="text-2xl font-semibold">50+ ML features</p>
                        <p class="text-sm text-white/80 mt-1">Velocity, volatility, sentiment proxies, and more.</p>
                    </div>
                    <div class="rounded-2xl bg-black text-white border border-white/15 p-4 shadow-lg">
                        <p class="text-sm text-white/70">Next steps</p>
                        <p class="text-2xl font-semibold">Guided actions</p>
                        <p class="text-sm text-white/80 mt-1">Playbooks and alerts ready to trigger from the dashboard.</p>
                    </div>
                </section>

                <section class="mt-12 grid lg:grid-cols-2 gap-8">
                    <div class="rounded-2xl bg-black text-white backdrop-blur border border-white/20 p-6 shadow-lg shadow-black/30">
                        <h2 class="text-xl font-semibold text-white mb-4">Key features</h2>
                        <ul class="space-y-3 text-white/80">
                            <li class="flex gap-3">
                                <span class="mt-2 h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                <div>
                                    <p class="font-medium text-white">Behavioral ML models</p>
                                    <p class="text-sm text-white/70">Continuously trained models predict churn, volatility, and momentum.</p>
                                </div>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2 h-2.5 w-2.5 rounded-full bg-sky-500"></span>
                                <div>
                                    <p class="font-medium text-white">Signals you can act on</p>
                                    <p class="text-sm text-white/70">Alerts and playbooks that map patterns to the right next step.</p>
                                </div>
                            </li>
                            <li class="flex gap-3">
                                <span class="mt-2 h-2.5 w-2.5 rounded-full bg-indigo-500"></span>
                                <div>
                                    <p class="font-medium text-white">Unified data layer</p>
                                    <p class="text-sm text-white/70">Blend bet imports, trends, and preferences for a single source of truth.</p>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <div class="rounded-2xl bg-black text-white backdrop-blur border border-white/20 p-6 shadow-lg shadow-black/30">
                        <h2 class="text-xl font-semibold text-white mb-4">FAQs</h2>
                        <div class="space-y-4 text-white/80">
                            <div>
                                <p class="font-medium text-white">How do predictions update?</p>
                                <p class="text-sm text-white/70">Models refresh as new bet history and user behavior land in the dashboard.</p>
                            </div>
                            <div>
                                <p class="font-medium text-white">Do I need to configure ML?</p>
                                <p class="text-sm text-white/70">No setup required—defaults are tuned for betting patterns, with overrides in preferences.</p>
                            </div>
                            <div>
                                <p class="font-medium text-white">Can teams collaborate?</p>
                                <p class="text-sm text-white/70">Yes—share dashboards, set alerts, and align on playbooks from a single workspace.</p>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="mt-14">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                        <div>
                            <p class="text-sm text-white/70 font-semibold uppercase tracking-wide">Pricing</p>
                            <h2 class="text-2xl font-semibold text-white">Pick the plan that fits</h2>
                            <p class="text-sm text-white/80">Start free, then unlock live scores, insights, and predictions as you grow.</p>
                        </div>
                        @auth
                            <a href="{{ route('dashboard') }}" class="inline-flex items-center rounded-lg bg-white px-4 py-2 text-sm font-semibold text-slate-900 shadow-sm hover:translate-y-[-1px] transition">
                                Go to dashboard
                            </a>
                        @endauth
                    </div>

                    <div class="grid gap-4 md:grid-cols-3">
                        <div class="rounded-2xl border border-white/15 bg-white/5 p-5 text-white shadow-lg">
                            <p class="text-xs font-semibold uppercase tracking-wide text-white/70">Free</p>
                            <p class="text-3xl font-semibold mt-2">€0</p>
                            <p class="text-sm text-white/80">Core dashboards, imports, and trends.</p>
                            <ul class="mt-4 space-y-2 text-sm text-white/80">
                                <li>✓ Imports, trends, reports</li>
                                <li>— Live scores</li>
                                <li>— Model insights & predictions</li>
                            </ul>
                            @guest
                                <a href="{{ route('register') }}" class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-white text-slate-900 px-4 py-2 text-sm font-semibold shadow-sm hover:bg-slate-100 transition">
                                    Get started free
                                </a>
                            @endguest
                        </div>

                        <div class="rounded-2xl border border-indigo-200 bg-white text-slate-900 p-5 shadow-xl">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Pro</p>
                                    <p class="text-3xl font-semibold mt-2">€15<span class="text-base font-medium">/mo</span></p>
                                    <p class="text-sm text-slate-600">€130 / year</p>
                                </div>
                                <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">Most popular</span>
                            </div>
                            <p class="mt-2 text-sm text-slate-700">Everything except predictions.</p>
                            <ul class="mt-4 space-y-2 text-sm text-slate-800">
                                <li>✓ Live scores</li>
                                <li>✓ Model insights</li>
                                <li>— Predictions (Elite)</li>
                            </ul>
                            @auth
                                <a href="{{ route('dashboard') }}" class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-indigo-600 text-white px-4 py-2 text-sm font-semibold shadow-sm hover:bg-indigo-500 transition">
                                    Upgrade from dashboard
                                </a>
                            @else
                                <a href="{{ route('register') }}" class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-indigo-600 text-white px-4 py-2 text-sm font-semibold shadow-sm hover:bg-indigo-500 transition">
                                    Try Pro
                                </a>
                            @endauth
                        </div>

                        <div class="rounded-2xl border border-emerald-200 bg-white text-slate-900 p-5 shadow-xl">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Elite</p>
                                    <p class="text-3xl font-semibold mt-2">€25<span class="text-base font-medium">/mo</span></p>
                                    <p class="text-sm text-slate-600">€200 / year</p>
                                </div>
                                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">All features</span>
                            </div>
                            <p class="mt-2 text-sm text-slate-700">Unlock predictions and everything in Pro.</p>
                            <ul class="mt-4 space-y-2 text-sm text-slate-800">
                                <li>✓ Live scores</li>
                                <li>✓ Model insights</li>
                                <li>✓ Predictions</li>
                            </ul>
                            @auth
                                <a href="{{ route('dashboard') }}" class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-emerald-600 text-white px-4 py-2 text-sm font-semibold shadow-sm hover:bg-emerald-500 transition">
                                    Upgrade from dashboard
                                </a>
                            @else
                                <a href="{{ route('register') }}" class="mt-4 inline-flex w-full items-center justify-center rounded-lg bg-emerald-600 text-white px-4 py-2 text-sm font-semibold shadow-sm hover:bg-emerald-500 transition">
                                    Go Elite
                                </a>
                            @endauth
                        </div>
                    </div>
                </section>
                <footer class="mt-14 border-t border-white/20 pt-8 pb-10 text-white/80">
                    <div class="flex flex-col gap-6">
                        <div class="flex flex-wrap items-center justify-between gap-4">
                            <div class="flex items-center gap-3 text-white">
                                <x-application-logo class="h-8 w-auto fill-current text-white drop-shadow-sm" />
                            </div>
                            <div class="flex items-center gap-3">
                                <a href="#" class="h-10 w-10 flex items-center justify-center rounded-full border border-white/20 bg-white/5 hover:bg-white/10 transition text-white text-sm font-semibold">X</a>
                                <a href="#" class="h-10 w-10 flex items-center justify-center rounded-full border border-white/20 bg-white/5 hover:bg-white/10 transition text-white text-sm font-semibold">in</a>
                                <a href="#" class="h-10 w-10 flex items-center justify-center rounded-full border border-white/20 bg-white/5 hover:bg-white/10 transition text-white text-sm font-semibold">YT</a>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-4 text-sm">
                            <a href="#" class="hover:text-white transition">Privacy Policy</a>
                            <span class="text-white/40">•</span>
                            <a href="#" class="hover:text-white transition">Terms &amp; Conditions</a>
                        </div>
                        <p class="text-[11px] text-white/60">Copyright © 2025 SensoryBet.com</p>
                    </div>
                </footer>
            </div>
        </div>
    </body>
</html>

