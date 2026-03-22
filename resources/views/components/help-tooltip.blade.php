@props(['title' => null, 'content' => ''])

@once
    <style>[x-cloak]{display:none!important;}</style>
@endonce

<span x-data="{ open: false }" class="relative inline-flex">
    <button
        type="button"
        class="inline-flex items-center justify-center rounded-full text-gray-400 hover:text-gray-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
        @mouseenter="open = true"
        @mouseleave="open = false"
        @focus="open = true"
        @blur="open = false"
    >
        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 6.75a.75.75 0 00-.75.75v.5a.75.75 0 001.5 0v-.5A.75.75 0 0012 6.75zM12 11.25a.75.75 0 00-.75.75v5.25a.75.75 0 001.5 0V12a.75.75 0 00-.75-.75z" />
            <circle cx="12" cy="12" r="9" stroke-width="1.7" />
        </svg>
    </button>

    <template x-if="open">
        <div
            x-transition:enter="transition ease-out duration-100"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
            x-transition:leave="transition ease-in duration-75"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="absolute z-50 mt-2 w-72 max-w-xs rounded-md bg-gray-900 px-3 py-2 text-xs text-gray-100 shadow-lg ring-1 ring-black ring-opacity-10"
            style="min-width: 12rem; right: 0;"
            @keydown.escape.window="open = false"
        >
            @if($title)
                <p class="font-semibold text-gray-50 mb-1">{{ $title }}</p>
            @endif
            <p class="leading-snug text-gray-200">{{ $content }}</p>
        </div>
    </template>
</span>

