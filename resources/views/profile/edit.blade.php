<x-app-layout>
    <x-slot name="header">
        <div x-data="{
            theme: window.__theme?.get() ?? 'light',
            toggle() {
                this.theme = this.theme === 'dark' ? 'light' : 'dark';
                window.__theme?.set(this.theme);
            },
            label() {
                return this.theme === 'dark' ? '{{ __('Light mode') }}' : '{{ __('Dark mode') }}';
            }
        }" class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Profile') }}
            </h2>
            <button type="button"
                @click="toggle()"
                class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v2m0 14v2m7-9h2M3 12H1m15.364-6.364l1.414 1.414M6.222 17.778l-1.414 1.414m0-14.142l1.414 1.414m10.556 10.556l1.414 1.414M12 8a4 4 0 100 8 4 4 0 000-8z" />
                </svg>
                <span x-text="label()"></span>
            </button>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl space-y-3">
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('Subscription Plan') }}</h3>
                    <p class="text-sm text-gray-600">
                        {{ __('Your current plan and next scheduled payment.') }}
                    </p>
                    @php
                        $plan = Auth::user()->subscription_plan ?? 'free';
                        $status = Auth::user()->subscription_status ?? 'inactive';
                        $next = Auth::user()->current_period_end ?? null;
                    @endphp
                    <div class="rounded-lg border border-gray-200 bg-gray-50 p-4">
                        <p class="text-sm font-semibold text-gray-900">
                            {{ __('Plan') }}: {{ ucfirst($plan) }}
                        </p>
                        <p class="text-sm text-gray-700">
                            {{ __('Status') }}: {{ $status }}
                        </p>
                        @if($plan !== 'free' && $next)
                            <p class="text-sm text-gray-700">
                                {{ __('Next payment') }}: {{ $next->format('M d, Y H:i') }}
                            </p>
                        @elseif($plan !== 'free')
                            <p class="text-sm text-gray-700">
                                {{ __('Next payment date is not available yet.') }}
                            </p>
                        @else
                            <p class="text-sm text-gray-700">
                                {{ __('Upgrade to Pro or Elite to unlock premium features.') }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
