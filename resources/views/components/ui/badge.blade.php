@props(['variant' => 'info', 'dot' => false])

@php
    $classes = match ($variant) {
        'success' => 'bg-[#e8f7f1] text-[#117254] border-[#c4eadb]',
        'warning' => 'bg-[#fef6e4] text-[#9a5b08] border-[#f4dca8]',
        'danger' => 'bg-[#fff0f1] text-[#ba2e39] border-[#f8c6cb]',
        'neutral' => 'bg-[#f1f5f9] text-[#475569] border-[#e2e8f0]',
        'navy' => 'bg-[#edf1f9] text-[#101d3b] border-[#d2dced]',
        default => 'bg-[#edf2ff] text-[#2a4ec5] border-[#d3dfff]',
    };

    $dotColor = match ($variant) {
        'success' => 'bg-[#168b67]',
        'warning' => 'bg-[#d97706]',
        'danger' => 'bg-[#dc2626]',
        'neutral' => 'bg-[#64748b]',
        'navy' => 'bg-[#101d3b]',
        default => 'bg-[var(--blue)]',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold tracking-tight whitespace-nowrap {$classes}"]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full {{ $dotColor }} shrink-0"></span>
    @endif
    {{ $slot }}
</span>
