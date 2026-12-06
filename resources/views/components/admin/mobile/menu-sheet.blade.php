@props(['tournament' => null])

@php
    $user = auth()->user();
    $groups = $adminNavGroups ?? [];
    $isSuperAdmin = $user->hasRole('super_admin');
@endphp

{{-- Backdrop --}}
<div
    x-show="mobileMenuOpen"
    x-transition.opacity.duration.200ms
    @click="mobileMenuOpen = false"
    style="display: none;"
    class="no-print lg:hidden fixed inset-0 z-40 bg-[#091226]/60 backdrop-blur-[2px]"
    aria-hidden="true"
></div>

{{-- Native Bottom Sheet: All Modules, Quick Commands & Account --}}
<section
    x-show="mobileMenuOpen"
    x-transition:enter="transition ease-out duration-250"
    x-transition:enter-start="translate-y-full opacity-90"
    x-transition:enter-end="translate-y-0 opacity-100"
    x-transition:leave="transition ease-in duration-180"
    x-transition:leave-start="translate-y-0 opacity-100"
    x-transition:leave-end="translate-y-full opacity-90"
    style="display: none;"
    role="dialog"
    aria-modal="true"
    aria-label="Menu Modul Panel Management"
    class="adm-sheet-panel no-print lg:hidden fixed inset-x-0 bottom-0 z-50 max-h-[88dvh] flex flex-col rounded-t-[26px] bg-[#f5f7fb] border-t border-[#dce3ef] overflow-hidden"
>
    {{-- Sheet Header + Drag Handle --}}
    <div class="bg-white px-4 pt-2.5 pb-3.5 border-b border-[#e4e9f2] shrink-0">
        <div class="adm-sheet-handle mb-3"></div>
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-2xl bg-[#0e1a35] text-white grid place-items-center text-xs font-extrabold shrink-0">
                    {{ $user->initials() }}
                </div>
                <div class="min-w-0 leading-tight">
                    <div class="text-sm font-extrabold text-[#101d3b] truncate">{{ $user->name }}</div>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="inline-flex items-center rounded-md bg-[#edf2ff] px-1.5 py-0.5 text-[10px] font-extrabold text-[var(--blue)]">
                            {{ $user->primaryRoleLabel() }}
                        </span>
                        <span class="text-[11px] text-[#64748b] truncate">{{ $user->email }}</span>
                    </div>
                </div>
            </div>
            <button
                type="button"
                @click="mobileMenuOpen = false"
                aria-label="Tutup menu"
                class="w-9 h-9 rounded-xl bg-[#f1f5fb] text-[#475569] grid place-items-center active:scale-95 shrink-0 cursor-pointer"
            >
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
    </div>

    {{-- Scrollable Body --}}
    <div class="flex-1 overflow-y-auto px-4 py-4 space-y-5">
        {{-- Quick Command Strip (RBAC-aware) --}}
        <div class="grid grid-cols-2 gap-2.5">
            @can('override_winner')
                <button
                    type="button"
                    @click="mobileMenuOpen = false; window.Livewire && window.Livewire.dispatch('open-winner-modal')"
                    class="flex items-center gap-2.5 rounded-2xl bg-[#edf2ff] border border-[#d6e2ff] px-3.5 py-3 text-left active:scale-[0.98] transition-transform cursor-pointer"
                >
                    <span class="w-8 h-8 rounded-xl bg-[var(--blue)] text-white grid place-items-center shrink-0">
                        <i data-lucide="trophy" class="w-4 h-4"></i>
                    </span>
                    <span class="min-w-0 leading-tight">
                        <span class="block text-xs font-extrabold text-[#101d3b] truncate">Pemenang</span>
                        <span class="block text-[10px] font-semibold text-[#284ec7] truncate">Override resmi</span>
                    </span>
                </button>
            @endcan

            @can('manage_publication')
                <button
                    type="button"
                    @click="mobileMenuOpen = false; window.Livewire && window.Livewire.dispatch('open-publication-modal')"
                    class="flex items-center gap-2.5 rounded-2xl bg-white border border-[#dce3ef] px-3.5 py-3 text-left active:scale-[0.98] transition-transform cursor-pointer"
                >
                    <span class="w-8 h-8 rounded-xl bg-[#edf1f9] text-[#101d3b] grid place-items-center shrink-0">
                        <i data-lucide="eye" class="w-4 h-4"></i>
                    </span>
                    <span class="min-w-0 leading-tight">
                        <span class="block text-xs font-extrabold text-[#101d3b] truncate">Publikasi</span>
                        <span class="block text-[10px] font-semibold text-[#64748b] truncate">Portal publik</span>
                    </span>
                </button>
            @endcan

            <a
                href="{{ route('public.home') }}"
                target="_blank"
                rel="noopener"
                class="{{ ($user->can('override_winner') xor $user->can('manage_publication')) ? '' : 'col-span-2' }} flex items-center justify-between gap-2.5 rounded-2xl bg-[#0e1a35] text-white px-4 py-3 active:scale-[0.99] transition-transform"
            >
                <span class="flex items-center gap-2.5 min-w-0">
                    <span class="w-8 h-8 rounded-xl bg-white/12 text-[#8bb0ff] grid place-items-center shrink-0">
                        <i data-lucide="globe" class="w-4 h-4"></i>
                    </span>
                    <span class="min-w-0 leading-tight">
                        <span class="block text-xs font-extrabold truncate">Buka Portal Publik</span>
                        <span class="block text-[10px] font-semibold text-[#9fb3d9] truncate">{{ $tournament->name ?? 'STM CUP 2026' }} · 36 KO</span>
                    </span>
                </span>
                <i data-lucide="arrow-up-right" class="w-4 h-4 text-[#8bb0ff] shrink-0"></i>
            </a>
        </div>

        {{-- Categorized Module Tile Launcher --}}
        @foreach ($groups as $group)
            <div>
                <div class="px-1 mb-2.5 flex items-center justify-between">
                    <span class="text-[10.5px] font-extrabold uppercase tracking-[0.14em] text-[#64748b]">{{ $group['label'] }}</span>
                    <span class="text-[10px] font-bold text-[#94a3b8]">{{ count($group['items']) }} modul</span>
                </div>
                <div class="grid grid-cols-3 gap-2.5">
                    @foreach ($group['items'] as $item)
                        @php
                            $isActive = request()->routeIs($item['route']);
                            $hasBadge = ! empty($item['badge']);
                        @endphp
                        <a
                            href="{{ route($item['route']) }}"
                            @click="mobileMenuOpen = false"
                            class="relative flex flex-col items-center justify-center text-center gap-2 rounded-2xl border px-2 py-3.5 transition-all active:scale-95 {{ $isActive ? 'bg-[#0e1a35] text-white border-[#0e1a35] shadow-sm' : 'bg-white text-[#101d3b] border-[#e4e9f2]' }}"
                        >
                            @if ($hasBadge)
                                <span class="absolute top-2 right-2 min-w-[18px] h-[18px] px-1 rounded-full {{ ($item['badge_variant'] ?? '') === 'danger' ? 'bg-[#dc2626]' : 'bg-[#d97706]' }} text-white text-[10px] font-extrabold tabular-nums grid place-items-center">
                                    {{ $item['badge'] > 99 ? '99+' : $item['badge'] }}
                                </span>
                            @elseif (! empty($item['is_live']))
                                <span class="absolute top-2.5 right-2.5 w-2 h-2 rounded-full bg-emerald-400"></span>
                            @endif

                            <span class="w-10 h-10 rounded-xl grid place-items-center {{ $isActive ? 'bg-white/15 text-white' : 'bg-[#f1f5fb] text-[var(--blue)]' }}">
                                <i data-lucide="{{ $item['icon'] }}" class="w-[19px] h-[19px]"></i>
                            </span>
                            <span class="text-[11.5px] font-bold leading-tight line-clamp-2">{{ $item['short_label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach

        {{-- Logout Action --}}
        <div class="pt-1 pb-2">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full flex items-center justify-center gap-2 rounded-2xl border border-[#fecdd3] bg-[#fff1f2] text-[#be2c38] py-3.5 text-xs font-extrabold active:scale-[0.99] transition-transform cursor-pointer"
                >
                    <i data-lucide="log-out" class="w-4 h-4"></i>
                    <span>Keluar dari Panel {{ $isSuperAdmin ? 'Super Admin' : 'Panitia' }}</span>
                </button>
            </form>
        </div>
    </div>
</section>
