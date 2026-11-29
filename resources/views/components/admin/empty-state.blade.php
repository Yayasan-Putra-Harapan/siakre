@props([
    'title',
    'description' => null,
    'actionUrl' => null,
    'actionLabel' => null,
])

<div class="p-8 sm:p-12 text-center">
    <div class="w-12 h-12 rounded-lg bg-slate-100 text-slate-500 border border-slate-200 flex items-center justify-center mx-auto mb-3 shadow-2xs">
        {{ $icon ?? '' }}
    </div>
    <h3 class="text-sm sm:text-base font-bold text-slate-900">{{ $title }}</h3>
    @if ($description)
        <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-md mx-auto leading-relaxed">
            {{ $description }}
        </p>
    @endif
    @if ($actionUrl && $actionLabel)
        <div class="mt-4">
            <a href="{{ $actionUrl }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold shadow-2xs transition">
                {{ $actionLabel }}
            </a>
        </div>
    @endif
</div>

