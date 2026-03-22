@props([
    'title' => '',
    'value' => '',
    'hint' => null,
    'badge' => null,
])

<div class="rounded-xl bg-white border border-slate-100 shadow-sm p-4 h-full">
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-sm text-slate-500">{{ $title }}</p>
            <p class="mt-2 text-2xl font-semibold text-slate-900">{{ $value }}</p>
            @if($hint)
                <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
            @endif
        </div>
        @if($badge)
            <span class="inline-flex items-center rounded-full bg-emerald-50 text-emerald-700 px-2.5 py-1 text-xs font-semibold">
                {{ $badge }}
            </span>
        @endif
    </div>
</div>

