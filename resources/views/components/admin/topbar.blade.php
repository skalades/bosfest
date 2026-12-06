@props(['title' => 'Dashboard'])

@php
    $user = auth()->user();
    $prevUrl = url()->previous();
    $backUrl = ($prevUrl && $prevUrl !== url()->current() && ! str_contains($prevUrl, '/login'))
        ? $prevUrl
        : route('admin.dashboard');
    $isDashboard = request()->routeIs('admin.dashboard');
@endphp

<header class="no-print hidden lg:flex sticky top-0 z-20 h-[68px] bg-white/90 backdrop-blur-md border-b border-[#e4e9f2] px-7 items-center justify-between gap-3">
    {{-- Left: Back + Breadcrumb --}}
    <div class="flex items-center gap-2.5 min-w-0">
        @if (! $isDashboard)
            <a
                href="{{ $backUrl }}"
                title="Kembali"
                class="inline-flex items-center gap-1.5 rounded-lg border border-[#dce3ef] bg-white px-2.5 py-1.5 text-xs font-bold text-[#334155] hover:bg-[#f6f8fc] hover:text-[#101d3b] transition-colors shrink-0"
            >
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                <span>Kembali</span>
            </a>
        @endif

        <nav class="flex items-center gap-1.5 text-xs text-[#64748b] min-w-0" aria-label="Breadcrumb">
            <a href="{{ route('admin.dashboard') }}" class="font-semibold hover:text-[#101d3b] transition-colors">Panel Panitia</a>
            <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#94a3b8] shrink-0"></i>
            <span class="font-extrabold text-[#101d3b] truncate">{{ $title }}</span>
        </nav>
    </div>

    {{-- Right: Quick Search + Command Actions + Profile Dropdown --}}
    <div class="flex items-center gap-2 shrink-0">
        <form action="{{ route('admin.schedule') }}" method="GET" class="hidden xl:block relative">
            <i data-lucide="search" class="w-3.5 h-3.5 text-[#94a3b8] pointer-events-none absolute left-3 top-1/2 -translate-y-1/2"></i>
            <input
                type="search"
                name="q"
                x-ref="globalSearch"
                value="{{ request('q') }}"
                placeholder="Cari laga atau tim..."
                class="w-52 focus:w-64 rounded-xl border border-[#dce3ef] bg-[#f8fafd] pl-8 pr-8 py-1.5 text-xs text-[#101d3b] placeholder:text-[#94a3b8] transition-all duration-150 focus:bg-white focus:border-[#101d3b] focus:outline-none"
            >
            <kbd class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 rounded border border-[#dce3ef] bg-white px-1.5 py-0.5 text-[10px] font-bold text-[#94a3b8]">/</kbd>
        </form>

        @can('override_winner')
            <button
                type="button"
                @click="window.Livewire && window.Livewire.dispatch('open-winner-modal')"
                class="inline-flex items-center gap-1.5 rounded-xl bg-[#edf2ff] border border-[#d6e2ff] text-[#284ec7] px-3 py-2 text-xs font-bold hover:bg-[#e1eaff] transition-colors cursor-pointer"
                title="Tetapkan Pemenang Manual / Override"
            >
                <i data-lucide="trophy" class="w-3.5 h-3.5 shrink-0"></i>
                <span class="hidden md:inline">Tetapkan Pemenang</span>
            </button>
        @endcan

        @can('manage_publication')
            <button
                type="button"
                @click="window.Livewire && window.Livewire.dispatch('open-publication-modal')"
                class="inline-flex items-center gap-1.5 rounded-xl bg-white border border-[#dce3ef] text-[#1e2e4f] px-3 py-2 text-xs font-bold hover:bg-[#f6f8fc] transition-colors cursor-pointer"
                title="Atur Status Publikasi Portal Publik"
            >
                <i data-lucide="eye" class="w-3.5 h-3.5 shrink-0 text-[#475569]"></i>
                <span class="hidden md:inline">Publikasi</span>
            </button>
        @endcan

        {{-- Profile Dropdown --}}
        <div class="relative pl-2 ml-1 border-l border-[#e4e9f2]" x-data="{ open: false }" @click.outside="open = false">
            <button
                type="button"
                @click="open = !open"
                :aria-expanded="open"
                class="flex items-center gap-2.5 rounded-xl p-1 pr-2 hover:bg-[#f4f7fc] transition-colors cursor-pointer"
            >
                <div class="w-8 h-8 rounded-full bg-[#101d3b] text-white grid place-items-center font-extrabold text-[11px] shrink-0">
                    {{ $user->initials() }}
                </div>
                <div class="hidden sm:block text-left leading-tight">
                    <div class="text-xs font-extrabold text-[#101d3b] max-w-[120px] truncate">{{ $user->name }}</div>
                    <div class="text-[10.5px] font-semibold text-[#64748b]">{{ $user->primaryRoleLabel() }}</div>
                </div>
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-[#94a3b8] hidden sm:block transition-transform duration-150" :class="open ? 'rotate-180' : ''"></i>
            </button>

            <div
                x-show="open"
                x-transition.origin.top.right.duration.150ms
                style="display: none;"
                class="absolute right-0 mt-2 w-60 rounded-2xl bg-white border border-[#dce3ef] shadow-[0_14px_34px_-12px_rgba(16,29,59,0.2)] py-2 z-40"
            >
                <div class="px-4 py-2.5 border-b border-[#edf1f7]">
                    <div class="text-xs font-extrabold text-[#101d3b] truncate">{{ $user->name }}</div>
                    <div class="text-[11px] text-[#64748b] truncate mt-0.5">{{ $user->email }}</div>
                    <div class="mt-2">
                        <x-ui.badge variant="navy">{{ $user->primaryRoleLabel() }}</x-ui.badge>
                    </div>
                </div>

                @if ($user->can('manage_accounts') || $user->can('manage_settings') || $user->can('view_audit'))
                    <div class="py-1.5 border-b border-[#edf1f7]">
                        @can('manage_accounts')
                            <a href="{{ route('admin.accounts') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-[#334155] hover:bg-[#f6f8fc] hover:text-[#101d3b]">
                                <i data-lucide="shield-check" class="w-3.5 h-3.5 text-[#64748b]"></i>
                                <span>Akun &amp; Hak Akses</span>
                            </a>
                        @endcan
                        @can('manage_settings')
                            <a href="{{ route('admin.settings') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-[#334155] hover:bg-[#f6f8fc] hover:text-[#101d3b]">
                                <i data-lucide="sliders-horizontal" class="w-3.5 h-3.5 text-[#64748b]"></i>
                                <span>Pengaturan Kompetisi</span>
                            </a>
                        @endcan
                        @can('view_audit')
                            <a href="{{ route('admin.audit') }}" class="flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-[#334155] hover:bg-[#f6f8fc] hover:text-[#101d3b]">
                                <i data-lucide="history" class="w-3.5 h-3.5 text-[#64748b]"></i>
                                <span>Audit Log &amp; Backup</span>
                            </a>
                        @endcan
                    </div>
                @endif

                <div class="pt-1.5 px-2">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-2.5 rounded-xl px-3 py-2 text-xs font-bold text-[#be2c38] hover:bg-[#fff1f2] transition-colors cursor-pointer">
                            <i data-lucide="log-out" class="w-3.5 h-3.5"></i>
                            <span>Keluar dari Panel</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</header>
