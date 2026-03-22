<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Notifications') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white shadow sm:rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-lg font-semibold text-gray-900">{{ __('Recent notifications') }}</p>
                        <p class="text-sm text-gray-600">{{ __('Unread') }}: {{ $unreadCount }}</p>
                    </div>
                    <form method="POST" action="{{ route('notifications.read') }}">
                        @csrf
                        <input type="hidden" name="all" value="1" />
                        <button type="submit" class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            {{ __('Mark all read') }}
                        </button>
                    </form>
                </div>

                <div class="mt-4 divide-y divide-gray-200">
                    @forelse ($notifications as $notification)
                        <div class="py-4 flex items-start justify-between gap-3 @if(!$notification->read_at) bg-indigo-50 px-3 -mx-3 rounded @endif">
                            <div>
                                <p class="text-sm font-semibold text-gray-900">{{ $notification->data['title'] ?? __('Notification') }}</p>
                                <p class="text-sm text-gray-700 mt-1">{{ $notification->data['message'] ?? '' }}</p>
                                <p class="text-xs text-gray-500 mt-1">{{ optional($notification->created_at)->diffForHumans() }}</p>
                            </div>
                            @if(!$notification->read_at)
                                <form method="POST" action="{{ route('notifications.read') }}">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $notification->id }}" />
                                    <button type="submit" class="text-xs font-medium text-indigo-600 hover:text-indigo-500">
                                        {{ __('Mark read') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="py-4 text-sm text-gray-600">{{ __('No notifications yet.') }}</p>
                    @endforelse
                </div>

                <div class="mt-4">
                    {{ $notifications->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

