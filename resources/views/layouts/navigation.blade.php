<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    <x-nav-link :href="route('bankroll.index')" :active="request()->routeIs('bankroll.*')">
                        {{ __('Bankroll') }}
                    </x-nav-link>
                    <x-nav-link :href="route('trends')" :active="request()->routeIs('trends')">
                        {{ __('Trends') }}
                    </x-nav-link>
                    <x-nav-link :href="route('bets.index')" :active="request()->routeIs('bets.*')">
                        {{ __('Historical bets') }}
                    </x-nav-link>
                    <x-nav-link :href="route('bet-simulator')" :active="request()->routeIs('bet-simulator')">
                        {{ __('Bet Simulator') }}
                    </x-nav-link>
                    <x-nav-link :href="route('imports.manual')" :active="request()->routeIs('imports.manual*')">
                        {{ __('Import bets') }}
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                @php
                    $bell = $notificationBell ?? ['unread' => 0, 'recent' => collect()];
                    $unread = $bell['unread'] ?? 0;
                @endphp

                <x-dropdown align="right" width="w-96" content-classes="p-0 bg-transparent">
                    <x-slot name="trigger">
                        <button class="relative inline-flex items-center justify-center rounded-full p-2 text-gray-500 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 mr-3">
                            <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.857 17.657A2 2 0 0113 19H11a2 2 0 01-1.857-1.343M5 8a7 7 0 1114 0c0 2.016.599 3.364 1.2 4.35.305.502.457.753.45.97a1 1 0 01-.43.78c-.17.12-.462.12-1.047.12H4.827c-.585 0-.877 0-1.047-.12a1 1 0 01-.43-.78c-.007-.217.145-.468.45-.97C4.401 11.364 5 10.016 5 8z" />
                            </svg>
                            @if($unread > 0)
                                <span class="absolute -top-1 -right-1 inline-flex items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[11px] font-semibold text-white">
                                    {{ $unread > 99 ? '99+' : $unread }}
                                </span>
                            @endif
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="bg-gray-900 text-gray-100">
                            <div class="flex items-center justify-between px-4 py-2 border-b border-gray-700">
                                <p class="text-sm font-semibold">{{ __('Notifications') }}</p>
                                <form method="POST" action="{{ route('notifications.read') }}">
                                    @csrf
                                    <input type="hidden" name="all" value="1" />
                                    <button type="submit" class="text-xs font-medium text-indigo-300 hover:text-indigo-200">
                                        {{ __('Mark all read') }}
                                    </button>
                                </form>
                            </div>

                            <div class="max-h-80 overflow-y-auto divide-y divide-gray-700">
                                @forelse(($bell['recent'] ?? []) as $note)
                                    <div class="px-4 py-3 @if(!$note->read_at) bg-gray-800 @endif">
                                        <p class="text-sm font-semibold">{{ $note->data['title'] ?? __('Notification') }}</p>
                                        <p class="text-xs text-gray-200 mt-1">{{ $note->data['message'] ?? '' }}</p>
                                        <p class="text-[11px] text-gray-400 mt-1">{{ optional($note->created_at)->diffForHumans() }}</p>
                                    </div>
                                @empty
                                    <p class="px-4 py-3 text-sm text-gray-300">{{ __('No notifications yet.') }}</p>
                                @endforelse
                            </div>

                            <div class="px-4 py-2 border-t border-gray-700 text-right">
                                <a href="{{ route('notifications.index') }}" class="text-sm font-medium text-indigo-300 hover:text-indigo-200">
                                    {{ __('View all') }}
                                </a>
                            </div>
                        </div>
                    </x-slot>
                </x-dropdown>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="px-4 py-2 border-b border-gray-100">
                            <p class="text-xs font-semibold text-gray-700">{{ __('Plan') }}: {{ ucfirst(Auth::user()->subscription_plan ?? 'free') }}</p>
                            @if((Auth::user()->subscription_plan ?? 'free') !== 'elite')
                                <button
                                    type="button"
                                    data-upgrade-trigger
                                    class="mt-2 inline-flex items-center rounded-md bg-indigo-600 px-3 py-1 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                                >
                                    {{ __('Upgrade') }}
                                </button>
                            @endif
                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <x-dropdown-link :href="route('preferences.edit')">
                            {{ __('Preferences') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('imports.manual')" :active="request()->routeIs('imports.manual*')">
                {{ __('Import bets') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('trends')" :active="request()->routeIs('trends')">
                {{ __('Trends') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('bets.index')" :active="request()->routeIs('bets.*')">
                {{ __('Bets') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('bankroll.index')" :active="request()->routeIs('bankroll.*')">
                {{ __('Bankroll') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                {{ __('Notifications') }}
                @if(($notificationBell['unread'] ?? 0) > 0)
                    <span class="ml-2 inline-flex items-center rounded-full bg-rose-600 px-2 py-0.5 text-xs font-semibold text-white">
                        {{ $notificationBell['unread'] > 99 ? '99+' : $notificationBell['unread'] }}
                    </span>
                @endif
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('bet-simulator')" :active="request()->routeIs('bet-simulator')">
                {{ __('Bet Simulator') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                <div class="mt-2 inline-flex items-center gap-2 rounded-md bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-700">
                    {{ __('Plan') }}: {{ ucfirst(Auth::user()->subscription_plan ?? 'free') }}
                </div>
                @if((Auth::user()->subscription_plan ?? 'free') !== 'elite')
                    <button
                        type="button"
                        data-upgrade-trigger
                        class="mt-2 inline-flex items-center rounded-md bg-indigo-600 px-3 py-1 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        {{ __('Upgrade') }}
                    </button>
                @endif
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <x-responsive-nav-link :href="route('preferences.edit')">
                    {{ __('Preferences') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
