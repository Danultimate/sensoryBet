@props([
    'title' => null,
    'description' => null,
])

<section {{ $attributes->merge(['class' => 'bg-white border border-slate-100 shadow-sm rounded-xl p-6 min-w-0']) }}>
    @if($title)
        <div class="flex items-start justify-between gap-4 mb-4">
            <div>
                <h3 class="text-lg font-semibold text-slate-900">{{ $title }}</h3>
                @if($description)
                    <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
                @endif
            </div>
            {{ $actions ?? '' }}
        </div>
    @endif

    {{ $slot }}
</section>

