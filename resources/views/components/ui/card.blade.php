@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'padded' => true,
    'divided' => false,
])

<section {{ $attributes->merge(['class' => 'bg-white border border-[#e4e9f2] rounded-2xl shadow-[0_1px_3px_rgba(16,29,59,0.04)] overflow-hidden']) }}>
    @if ($title || isset($actions))
        <header class="flex flex-wrap items-start justify-between gap-3 px-4 sm:px-5 pt-4 sm:pt-5 {{ $divided || ! $padded ? 'pb-3.5 sm:pb-4 border-b border-[#edf1f7]' : 'pb-3' }}">
            <div class="flex items-start gap-2.5 sm:gap-3 min-w-0">
                @if ($icon)
                    <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-[#f1f5fb] text-[#101d3b] grid place-items-center shrink-0 mt-0.5">
                        <i data-lucide="{{ $icon }}" class="w-4 h-4"></i>
                    </div>
                @endif
                <div class="min-w-0">
                    @if ($title)
                        <h2 class="text-[14.5px] sm:text-[15px] font-extrabold tracking-tight text-[#101d3b] leading-snug m-0">{{ $title }}</h2>
                    @endif
                    @if ($subtitle)
                        <p class="text-[11.5px] sm:text-xs text-[#64748b] mt-1 mb-0 leading-relaxed">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2 shrink-0 w-full sm:w-auto">
                    {{ $actions }}
                </div>
            @endisset
        </header>
    @endif

    <div class="{{ $padded ? ($title || isset($actions) ? ($divided ? 'p-4 sm:p-5' : 'px-4 sm:px-5 pb-4 sm:pb-5 pt-1') : 'p-4 sm:p-5') : '' }}">
        {{ $slot }}
    </div>
</section>
