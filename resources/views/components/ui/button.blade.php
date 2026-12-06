@props(['variant' => 'primary', 'type' => 'button', 'size' => 'md'])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-[10px] font-bold transition-all duration-150 active:scale-[0.99] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--blue)]/40 disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer';
    $sizes = match ($size) {
        'xs' => 'px-2.5 py-1 text-[11px] min-h-[28px]',
        'sm' => 'px-3 py-1.5 text-xs min-h-[34px]',
        'lg' => 'px-5 py-2.5 text-sm min-h-[44px]',
        default => 'px-4 py-2 text-[13px] min-h-[38px]',
    };
    $variants = match ($variant) {
        'navy' => 'bg-[#101d3b] text-white hover:bg-[#192b54] shadow-xs',
        'secondary' => 'bg-[#edf2ff] text-[#284ec7] border border-[#d6e2ff] hover:bg-[#e1eaff]',
        'light' => 'bg-white text-[#1e2e4f] border border-[#dce3ef] hover:bg-[#f6f8fc] hover:border-[#c8d4e6]',
        'danger' => 'bg-[#fff1f2] text-[#be2c38] border border-[#fecdd3] hover:bg-[#ffe4e6]',
        'success' => 'bg-[#168b67] text-white hover:bg-[#117355] shadow-xs',
        'ghost' => 'bg-transparent text-[#475569] hover:bg-[#eef2f8] hover:text-[#101d3b]',
        default => 'bg-[var(--blue)] text-white hover:opacity-95 shadow-xs',
    };
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "{$base} {$sizes} {$variants}"]) }}>
    {{ $slot }}
</button>
