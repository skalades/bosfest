@php
    $items = $adminBottomNav ?? [];
    $primaryRoutes = array_map(fn (array $item) => $item['route'], $items);
    $isSecondaryActive = ! collect($primaryRoutes)->contains(fn (string $r) => request()->routeIs($r));
    $pendingTickets = (int) ($adminBadges['pending_tickets_count'] ?? 0);
    $hasMenuNotification = $pendingTickets > 0 && ! in_array('admin.tickets', $primaryRoutes, true);
@endphp

<nav
    class="adm-mobile-tabbar no-print lg:hidden fixed inset-x-0 bottom-0 z-30 px-2 pt-1"
    aria-label="Navigasi utama mobile"
>
    <div class="grid grid-cols-5 items-center max-w-lg mx-auto">
        @foreach ($items as $item)
            @php
                $isActive = request()->routeIs($item['route']);
                $hasBadge = ! empty($item['badge']);
                $isLiveItem = ! empty($item['is_live']);
            @endphp
            <a
                href="{{ route($item['route']) }}"
                class="adm-mobile-tab {{ $isActive ? 'is-active' : '' }}"
                @if ($isActive) aria-current="page" @endif
            >
                <span class="adm-mobile-tab-pill relative">
                    <i data-lucide="{{ $item['icon'] }}" class="w-[19px] h-[19px]"></i>
                    @if ($hasBadge)
                        <span class="absolute -top-0.5 right-0.5 min-w-[16px] h-[16px] px-1 rounded-full {{ ($item['badge_variant'] ?? '') === 'danger' ? 'bg-[#dc2626]' : 'bg-[#d97706]' }} text-white text-[9.5px] font-extrabold tabular-nums grid place-items-center ring-2 ring-white">
                            {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                        </span>
                    @elseif ($isLiveItem)
                        <span class="absolute top-0.5 right-1.5 w-1.5 h-1.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                    @endif
                </span>
                <span class="truncate max-w-full">{{ $item['short_label'] }}</span>
            </a>
        @endforeach

        {{-- 5th Slot: App Launcher / All Modules Sheet --}}
        <button
            type="button"
            @click="mobileMenuOpen ? closeMobileSheets() : openMobileMenu()"
            :class="(mobileMenuOpen || {{ $isSecondaryActive ? 'true' : 'false' }}) ? 'is-active' : ''"
            class="adm-mobile-tab"
            :aria-expanded="mobileMenuOpen"
            aria-label="Buka semua menu panel"
        >
            <span class="adm-mobile-tab-pill relative">
                <i data-lucide="layout-grid" class="w-[19px] h-[19px]"></i>
                @if ($hasMenuNotification)
                    <span class="absolute top-0.5 right-1.5 w-2 h-2 rounded-full bg-[#d97706] ring-2 ring-white"></span>
                @endif
            </span>
            <span>Menu</span>
        </button>
    </div>
</nav>
