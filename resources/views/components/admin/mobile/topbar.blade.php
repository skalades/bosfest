@props([
    'title' => 'Dashboard',
    'eyebrow' => null,
    'tournament' => null,
])

@php
    $user = auth()->user();
    $isDashboard = request()->routeIs('admin.dashboard');
    $isLivePage = request()->routeIs('admin.live');
    $liveCount = (int) ($adminBadges['live_count'] ?? 0);

    $prevUrl = url()->previous();
    $backUrl = ($prevUrl && $prevUrl !== url()->current() && ! str_contains($prevUrl, '/login'))
        ? $prevUrl
        : route('admin.dashboard');
@endphp

<header class="adm-mobile-topbar no-print lg:hidden sticky top-0 z-30 flex items-center justify-between gap-2.5 px-3.5">
    {{-- Left: Brand on Home OR Back Button + Page Title on Sub-pages --}}
    <div class="flex items-center gap-2.5 min-w-0 flex-1">
        @if ($isDashboard)
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
                @if ($tournament?->logoUrl())
                    <img src="{{ $tournament->logoUrl() }}" alt="Logo {{ $tournament->name }}" class="w-9 h-9 rounded-xl object-contain bg-[#0e1a35] p-1 shrink-0 shadow-xs">
                @else
                    <div class="w-9 h-9 rounded-xl bg-[#0e1a35] text-white grid place-items-center font-extrabold text-sm shrink-0 shadow-xs">
                        B
                    </div>
                @endif
                <div class="min-w-0 leading-tight">
                    <div class="text-[13px] font-extrabold tracking-[0.08em] text-[#101d3b] uppercase truncate">BOSFEST</div>
                    <div class="text-[10.5px] font-semibold text-[#64748b] truncate">
                        {{ $tournament->name ?? 'STM CUP 2026' }}
                    </div>
                </div>
            </a>
        @else
            <a
                href="{{ $backUrl }}"
                aria-label="Kembali"
                class="w-9 h-9 rounded-xl border border-[#e2e8f2] bg-[#f8fafd] text-[#101d3b] grid place-items-center active:scale-95 transition-transform shrink-0"
            >
                <i data-lucide="arrow-left" class="w-4 h-4"></i>
            </a>
            <div class="min-w-0 leading-tight">
                <div class="text-[14px] font-extrabold text-[#101d3b] tracking-tight truncate">{{ $title }}</div>
                <div class="text-[10px] font-bold tracking-[0.12em] uppercase text-[#64748b] truncate">
                    {{ $tournament->name ?? 'STM CUP 2026' }}
                </div>
            </div>
        @endif
    </div>

    {{-- Right: Live Pulse Pill + Search Trigger + Profile / Menu Trigger --}}
    <div class="flex items-center gap-1.5 shrink-0">
        @if ($liveCount > 0 && ! $isLivePage)
            <a
                href="{{ route('admin.live') }}"
                class="inline-flex items-center gap-1.5 rounded-full bg-[#fff0f1] border border-[#f8c6cb] px-2.5 py-1.5 text-[11px] font-extrabold text-[#ba2e39] active:scale-95 transition-transform"
                title="Buka laga yang sedang LIVE"
            >
                <span class="adm-live-dot"></span>
                <span class="tabular-nums">{{ $liveCount }} LIVE</span>
            </a>
        @endif

        <button
            type="button"
            @click="openMobileSearch()"
            aria-label="Cari modul atau pertandingan"
            class="w-9 h-9 rounded-xl border border-[#e2e8f2] bg-white text-[#334155] grid place-items-center active:scale-95 transition-transform cursor-pointer"
        >
            <i data-lucide="search" class="w-4 h-4"></i>
        </button>

        <button
            type="button"
            @click="openMobileMenu()"
            aria-label="Buka menu dan profil"
            class="relative w-9 h-9 rounded-xl bg-[#0e1a35] text-white grid place-items-center text-[11px] font-extrabold active:scale-95 transition-transform cursor-pointer shadow-xs"
        >
            {{ $user->initials() }}
        </button>
    </div>
</header>
