@props(['tournament' => null])

@php
    $user = auth()->user();
    $isSuperAdmin = $user->hasRole('super_admin');
    $groups = $adminNavGroups ?? [];

    $itemClass = function (string $routeName): string {
        if (request()->routeIs($routeName)) {
            return 'relative bg-[#1b2e59] text-white shadow-[inset_0_1px_0_rgba(255,255,255,0.06)] before:content-[\'\'] before:absolute before:left-0 before:top-2 before:bottom-2 before:w-[3px] before:rounded-r-full before:bg-[var(--blue)]';
        }

        return 'text-[#a9b9d9] hover:bg-white/[0.06] hover:text-white';
    };
@endphp

{{-- Architectural Deep Navy Sidebar (Desktop lg+) --}}
<aside
    class="no-print hidden lg:flex sticky top-0 h-screen z-30 w-[264px] bg-[#0e1a35] text-white border-r border-white/[0.08] flex-col"
>
    {{-- Brand Lockup --}}
    <div class="h-[68px] px-5 flex items-center justify-between gap-2 border-b border-white/[0.08] shrink-0">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0 group">
            @if ($tournament?->logoUrl())
                <img src="{{ $tournament->logoUrl() }}" alt="Logo {{ $tournament->name }}" class="w-11 h-11 object-contain shrink-0 drop-shadow-[0_3px_10px_rgba(0,0,0,0.4)] transition-transform duration-150 group-hover:scale-105">
            @else
                <div class="w-9 h-9 rounded-xl bg-[var(--blue)] grid place-items-center font-extrabold text-base text-white shrink-0 shadow-sm transition-transform duration-150 group-hover:scale-105">
                    B
                </div>
            @endif
            <div class="min-w-0">
                <strong class="block tracking-[0.1em] text-[13px] font-extrabold leading-tight text-white">BOSFEST</strong>
                <small class="block text-[#8da2c9] text-[10px] font-semibold tracking-[0.14em] uppercase truncate">
                    {{ $isSuperAdmin ? 'Super Admin Console' : 'Sport Management' }}
                </small>
            </div>
        </a>
    </div>

    {{-- Scrollable Navigation Tree (Single Source of Truth: AdminNavigation) --}}
    <nav class="adm-sidebar-scroll flex-1 overflow-y-auto px-3 py-4 space-y-5" aria-label="Navigasi panel panitia">
        @foreach ($groups as $group)
            <div>
                <p class="px-3 mb-2 text-[10px] font-extrabold tracking-[0.16em] text-[#6d82ac] uppercase">{{ $group['label'] }}</p>
                <div class="space-y-0.5">
                    @foreach ($group['items'] as $item)
                        @php
                            $hasBadge = ! empty($item['badge']);
                            $isLiveItem = ! empty($item['is_live']);
                        @endphp
                        <a href="{{ route($item['route']) }}" class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-[13px] font-semibold transition-colors {{ $itemClass($item['route']) }}">
                            <span class="flex items-center gap-3 min-w-0">
                                <i data-lucide="{{ $item['icon'] }}" class="w-[17px] h-[17px] shrink-0 opacity-90"></i>
                                <span class="truncate">{{ $item['label'] }}</span>
                            </span>
                            @if ($hasBadge)
                                <span class="inline-flex items-center justify-center min-w-[20px] h-[18px] px-1.5 rounded-full text-[10px] font-extrabold tabular-nums shrink-0 {{ ($item['badge_variant'] ?? '') === 'danger' ? 'bg-red-500/90 text-white' : 'bg-amber-400/20 text-amber-200 border border-amber-400/30' }}">
                                    {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                                </span>
                            @elseif ($isLiveItem)
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400/80 shrink-0"></span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    {{-- Sidebar Footer: Portal Publik & Active Tournament --}}
    <div class="p-3 border-t border-white/[0.08] space-y-2.5 shrink-0">
        <a
            href="{{ route('public.home') }}"
            target="_blank"
            rel="noopener"
            class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.11] text-xs font-bold text-[#c7d6f5] hover:text-white transition-colors"
        >
            <span class="flex items-center gap-2.5 min-w-0">
                <i data-lucide="globe" class="w-4 h-4 shrink-0 text-[#7ea4f8]"></i>
                <span class="truncate">Lihat Portal Publik</span>
            </span>
            <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 shrink-0 opacity-75"></i>
        </a>

        <div class="px-2.5 pt-1 flex items-center justify-between text-[10.5px] text-[#7a8eb6]">
            <span class="font-bold tracking-wider uppercase truncate">{{ $tournament->name ?? 'STM CUP 2026' }}</span>
            <span class="shrink-0 font-semibold text-[#94a8cf]">36 KO</span>
        </div>
    </div>
</aside>
