<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Preferences') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status') === 'preferences-updated')
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">
                    {{ __('Preferences saved') }}
                </div>
            @endif

            <div class="p-4 sm:p-6 bg-white shadow sm:rounded-lg">
                <div class="flex items-start justify-between gap-4 mb-4">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Preferences') }}</h3>
                        <p class="mt-1 text-sm text-gray-500">{{ __('Choose your default currency for dashboards and bets.') }}</p>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="text-sm text-indigo-600 hover:text-indigo-500">{{ __('Back to profile') }}</a>
                </div>

                <form method="POST" action="{{ route('preferences.update') }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div class="space-y-1">
                        <x-input-label for="preferred_currency" :value="__('Currency')" />
                        <select
                            id="preferred_currency"
                            name="preferred_currency"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            @foreach (['USD' => __('USD — US Dollar'), 'GBP' => __('GBP — British Pound'), 'EUR' => __('EUR — Euro')] as $value => $label)
                                <option value="{{ $value }}" @selected(old('preferred_currency', $user->preferred_currency ?? $preferredCurrency ?? 'USD') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('preferred_currency')" />
                    </div>

                    <div class="space-y-1">
                        <x-input-label for="language" :value="__('Language')" />
                        <select
                            id="language"
                            name="language"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            @foreach (['en' => __('English'), 'es' => __('Spanish')] as $value => $label)
                                <option value="{{ $value }}" @selected(old('language', $user->language ?? 'en') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('language')" />
                        <p class="text-xs text-gray-500">{{ __('Language preference applies to your dashboard and trends pages.') }}</p>
                    </div>

                    <div class="space-y-2">
                        <x-input-label :value="__('Sports')" />
                        <p class="text-sm text-gray-600">{{ __('Select the sports you want to see in new opportunities. At least one is required.') }}</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach ($sportsOptions as $sportKey => $label)
                                <label class="flex items-start gap-2 rounded border border-gray-200 px-3 py-2">
                                    <input
                                        type="checkbox"
                                        name="preferred_sports[]"
                                        value="{{ $sportKey }}"
                                        class="mt-1 h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                        @checked(in_array($sportKey, old('preferred_sports', $selectedSports ?? []), true))
                                    />
                                    <span class="text-sm text-gray-800">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('preferred_sports')" />
                        <x-input-error :messages="$errors->get('preferred_sports.*')" />
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="submit" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            {{ __('Save preferences') }}
                        </button>
                        <span class="text-sm text-gray-500">{{ __('Applies to dashboards, imports, and bet displays.') }}</span>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

