@props([
    'title' => 'Dashboard',
    'subtitle' => null,
    'eyebrow' => null,
    'hidePageHeader' => false,
])

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0e1a35">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · BOSFEST Sport Management</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ $activeTournament?->googleFontHref() ?? 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap' }}" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/lucide@0.577.0/dist/umd/lucide.min.js" defer></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        :root {
            --blue: {{ $activeTournament->primary_color ?? '#315de8' }};
            --font-sans: '{{ $activeTournament?->safeThemeFont() ?? 'DM Sans' }}', ui-sans-serif, system-ui, -apple-system, sans-serif;
        }
        body { font-family: var(--font-sans); }
    </style>
</head>
<body
    class="adm-panel-body bg-[#f5f7fb] text-[#101d3b] text-sm antialiased overflow-x-clip"
    x-data="{
        mobileMenuOpen: false,
        mobileSearchOpen: false,
        openMobileMenu() {
            this.mobileSearchOpen = false;
            this.mobileMenuOpen = true;
            this.$nextTick(() => refreshLucideIcons());
        },
        openMobileSearch() {
            this.mobileMenuOpen = false;
            this.mobileSearchOpen = true;
            this.$nextTick(() => refreshLucideIcons());
        },
        closeMobileSheets() {
            this.mobileMenuOpen = false;
            this.mobileSearchOpen = false;
        }
    }"
    :class="(mobileMenuOpen || mobileSearchOpen) ? 'overflow-hidden lg:overflow-auto' : ''"
    @keydown.escape.window="closeMobileSheets()"
    @keydown.window="if ($event.key === '/' && !['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) && $refs.globalSearch && window.innerWidth >= 1024) { $event.preventDefault(); $refs.globalSearch.focus(); }"
>
    <div class="min-h-screen lg:grid lg:grid-cols-[264px_minmax(0,1fr)]">
        {{-- Desktop Architectural Sidebar (lg+) --}}
        <x-admin.sidebar :tournament="$activeTournament ?? null" />

        {{-- Main Content Shell --}}
        <div class="min-w-0 flex flex-col min-h-screen">
            {{-- Dedicated Mobile App Topbar (< lg) --}}
            <x-admin.mobile.topbar :title="$title" :eyebrow="$eyebrow" :tournament="$activeTournament ?? null" />

            {{-- Desktop Command Topbar (lg+) --}}
            <x-admin.topbar :title="$title" />

            <main class="adm-mobile-main-pad flex-1 px-3.5 pt-4 sm:px-6 sm:pt-6 lg:p-7 max-w-[1480px] w-full mx-auto">
                @if (! $hidePageHeader)
                    <div class="no-print flex flex-col sm:flex-row sm:flex-wrap sm:items-end sm:justify-between gap-3 sm:gap-4 mb-4 sm:mb-6">
                        <div class="min-w-0">
                            <p class="text-[10.5px] sm:text-[11px] font-extrabold tracking-[0.14em] uppercase text-[var(--blue)]">
                                {{ $eyebrow ?? 'COMMAND CENTER · '.strtoupper($activeTournament->name ?? 'STM CUP 2026') }}
                            </p>
                            <h1 class="hidden lg:block text-[26px] font-extrabold tracking-tight text-[#101d3b] mt-1 leading-tight">{{ $title }}</h1>
                            @if ($subtitle)
                                <p class="text-[12.5px] sm:text-[13px] text-[#64748b] mt-1 leading-relaxed max-w-2xl">{{ $subtitle }}</p>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 shrink-0 overflow-x-auto no-scrollbar pb-0.5 sm:pb-0 sm:flex-wrap">
                            @isset($headerActions)
                                {{ $headerActions }}
                            @else
                                <x-ui.badge :variant="app()->isProduction() ? 'success' : 'info'" dot>
                                    Sistem Aktif · {{ strtoupper(config('app.env')) }}
                                </x-ui.badge>
                            @endisset
                        </div>
                    </div>
                @endif

                @if (session('toast'))
                    <x-ui.alert variant="success" class="no-print mb-4 sm:mb-5">{{ session('toast') }}</x-ui.alert>
                @endif

                @if ($errors->any())
                    <x-ui.alert variant="danger" class="no-print mb-4 sm:mb-5">{{ $errors->first() }}</x-ui.alert>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Dedicated Mobile Navigation Chrome (< lg) --}}
    <x-admin.mobile.bottom-nav />
    <x-admin.mobile.menu-sheet :tournament="$activeTournament ?? null" />
    <x-admin.mobile.search-sheet />

    {{-- Global Livewire Header Modals (Tetapkan Pemenang & Status Publikasi) --}}
    <livewire:admin.header-modals />

    {{-- Live Toast Listener (auto-clears Mobile Bottom Tab Bar) --}}
    <div
        x-data="{ show: false, message: '', variant: 'info', timer: null }"
        x-on:toast.window="clearTimeout(timer); message = $event.detail.message || $event.detail; variant = $event.detail.variant || 'info'; show = true; timer = setTimeout(() => show = false, 3600)"
        x-show="show"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 translate-y-2"
        style="display: none;"
        class="adm-mobile-toast no-print fixed inset-x-3.5 sm:inset-x-auto sm:right-5 z-50 flex items-center gap-2.5 rounded-2xl sm:rounded-xl px-4 py-3 text-xs font-bold text-white shadow-2xl sm:max-w-sm border border-white/10"
        :class="variant === 'error' ? 'bg-[#b92d38]' : 'bg-[#0e1a35]'"
    >
        <span class="w-2 h-2 rounded-full shrink-0" :class="variant === 'error' ? 'bg-red-200' : 'bg-emerald-400'"></span>
        <span x-text="message"></span>
    </div>

    @livewireScripts
    <script>
        function refreshLucideIcons() {
            if (window.lucide) {
                window.lucide.createIcons();
            }
        }
        document.addEventListener('DOMContentLoaded', refreshLucideIcons);
        document.addEventListener('livewire:navigated', refreshLucideIcons);
        document.addEventListener('livewire:init', () => {
            Livewire.hook('morph.updated', () => setTimeout(refreshLucideIcons, 20));
        });
    </script>
</body>
</html>
