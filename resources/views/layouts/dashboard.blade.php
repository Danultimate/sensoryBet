<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }} — {{ __('Dashboard') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50">
        <div class="min-h-screen">
            @include('layouts.navigation')

            @isset($header)
                <header class="bg-white shadow-sm border-b border-slate-100">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                {{ $slot }}
            </main>
        </div>

        <x-modal name="upgrade-modal" maxWidth="2xl">
            <div class="p-6 space-y-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900">{{ __('Choose your plan') }}</h2>
                        <p class="text-sm text-slate-600">{{ __('Select a plan to continue securely in Stripe Checkout.') }}</p>
                    </div>
                    <button
                        type="button"
                        x-on:click="$dispatch('close-modal', 'upgrade-modal')"
                        class="text-slate-500 hover:text-slate-700"
                        aria-label="{{ __('Close') }}"
                    >
                        ✕
                    </button>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Pro</p>
                                <p class="text-lg font-semibold text-slate-900">€15 / {{ __('month') }}</p>
                                <p class="text-sm text-slate-600">€130 / {{ __('year') }}</p>
                            </div>
                            <span class="rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-inset ring-indigo-200">{{ __('Best for power users') }}</span>
                        </div>
                        <ul class="mt-3 space-y-2 text-sm text-slate-700">
                            <li>✓ {{ __('Live scores and model insights') }}</li>
                            <li>✓ {{ __('Imports, trends, and reports') }}</li>
                            <li>— {{ __('Predictions available on Elite') }}</li>
                        </ul>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('billing.checkout', ['plan' => 'pro', 'interval' => 'monthly']) }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    {{ __('€15/mo Checkout') }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('billing.checkout', ['plan' => 'pro', 'interval' => 'annual']) }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center rounded-lg border border-indigo-200 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                                    {{ __('€130/yr Checkout') }}
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Elite</p>
                                <p class="text-lg font-semibold text-slate-900">€25 / {{ __('month') }}</p>
                                <p class="text-sm text-slate-600">€200 / {{ __('year') }}</p>
                            </div>
                            <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-200">{{ __('All features') }}</span>
                        </div>
                        <ul class="mt-3 space-y-2 text-sm text-slate-700">
                            <li>✓ {{ __('Everything in Pro') }}</li>
                            <li>✓ {{ __('Predictions and model signals') }}</li>
                            <li>✓ {{ __('Priority access to new features') }}</li>
                        </ul>
                        <div class="mt-4 flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('billing.checkout', ['plan' => 'elite', 'interval' => 'monthly']) }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                                    {{ __('€25/mo Checkout') }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('billing.checkout', ['plan' => 'elite', 'interval' => 'annual']) }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center rounded-lg border border-emerald-200 px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2">
                                    {{ __('€200/yr Checkout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <p class="text-xs text-slate-500">{{ __('You will be redirected to Stripe. Subscription status updates automatically once Stripe confirms payment.') }}</p>
            </div>
        </x-modal>
        @stack('scripts')
    </body>
</html>

