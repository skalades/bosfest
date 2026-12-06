@props([
    'label',
    'value',
    'hint' => null,
    'icon' => 'activity',
    'accent' => 'blue',
    'href' => null,
    'progress' => null,
    'live' => false,
])

@php
    $iconTheme = match ($accent) {
        'emerald' => 'bg-[#e8f7f1] text-[#147a5a]',
        'amber' => 'bg-[#fef3dc] text-[#a86408]',
        'rose' => 'bg-[#feecee] text-[#c03540]',
        'navy' => 'bg-[#edf1f9] text-[#101d3b]',
        default => 'bg-[#edf2ff] text-[var(--blue)]',
    };

    $barTheme = match ($accent) {
        'emerald' => 'bg-[#168b67]',
        'amber' => 'bg-[#d97706]',
        'rose' => 'bg-[#d94d56]',
        'navy' => 'bg-[#101d3b]',
        default => 'bg-[var(--blue)]',
    };

    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge([
        'class' => 'group relative block bg-white border border-[#e4e9f2] rounded-2xl p-3.5 sm:p-5 shadow-[0_1px_3px_rgba(16,29,59,0.04)] transition-all duration-150 '.($href ? 'hover:border-[#c3d2ec] hover:shadow-[0_8px_22px_-10px_rgba(16,29,59,0.14)] hover:-translate-y-0.5' : ''),
    ]) }}
>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="flex items-center gap-2 text-xs font-semibold text-[#64748b]">
                @if ($live)
                    <span class="adm-live-dot" aria-hidden="true"></span>
                @endif
                <span class="truncate">{{ $label }}</span>
            </div>
            <div class="text-[22px] sm:text-[26px] font-extrabold text-[#101d3b] tracking-tight tabular-nums leading-tight mt-1.5 sm:mt-2">
                {{ $value }}
            </div>
        </div>
        <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl {{ $iconTheme }} grid place-items-center shrink-0 transition-transform duration-150 {{ $href ? 'group-hover:scale-105' : '' }}">
            <i data-lucide="{{ $icon }}" class="w-4 h-4 sm:w-[18px] sm:h-[18px]"></i>
        </div>
    </div>

    @if (! is_null($progress))
        <div class="mt-3.5 h-1.5 w-full rounded-full bg-[#eef2f8] overflow-hidden">
            <div class="h-full rounded-full {{ $barTheme }} transition-all duration-500" style="width: {{ max(0, min(100, (int) $progress)) }}%"></div>
        </div>
    @endif

    @if ($hint)
        <div class="mt-2.5 flex items-center justify-between gap-2 text-[11.5px] text-[#64748b]">
            <span class="truncate">{{ $hint }}</span>
            @if ($href)
                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 text-[#94a3b8] group-hover:text-[var(--blue)] shrink-0 transition-colors"></i>
            @endif
        </div>
    @endif
</{{ $tag }}>
