@props([
    'title',
    'description' => null,
    'actionUrl' => null,
    'actionLabel' => null,
])

<div class="p-8 sm:p-12 text-center">
    <div class="w-12 h-12 rounded-xl bg-[#EEF4FF] text-[#2563EB] border border-[#C9DCFE] flex items-center justify-center mx-auto mb-3 shadow-2xs">
        {{ $icon ?? '' }}
    </div>
    <h3 class="text-sm sm:text-base font-bold text-[#051847]">{{ $title }}</h3>
    @if ($description)
        <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-md mx-auto leading-relaxed">
            {{ $description }}
        </p>
    @endif
    @if ($actionUrl && $actionLabel)
        <div class="mt-4">
            <a href="{{ $actionUrl }}"
               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#2563EB] hover:bg-[#1B4CB8] text-white text-xs font-bold shadow-xs transition">
                {{ $actionLabel }}
            </a>
        </div>
    @endif
</div>

