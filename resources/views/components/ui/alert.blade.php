@props(['variant' => 'info', 'icon' => null])

@php
    $styles = match ($variant) {
        'success' => 'bg-[#effaf5] border-[#bfe8d6] text-[#10664a]',
        'warning' => 'bg-[#fffaf0] border-[#f3d9a4] text-[#8a5308]',
        'danger' => 'bg-[#fff2f3] border-[#f5c2c7] text-[#a62632]',
        default => 'bg-[#f4f8ff] border-[#d6e4ff] text-[#274472]',
    };

    $defaultIcon = match ($variant) {
        'success' => 'check-circle-2',
        'warning' => 'alert-triangle',
        'danger' => 'alert-circle',
        default => 'info',
    };
@endphp

<div {{ $attributes->merge(['class' => "flex items-start gap-2.5 rounded-xl border px-4 py-3 text-xs leading-relaxed {$styles}"]) }} role="status">
    <i data-lucide="{{ $icon ?? $defaultIcon }}" class="w-4 h-4 shrink-0 mt-0.5 opacity-85"></i>
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
