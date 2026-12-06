@props(['title' => null])
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? ($activeTournament->name ?? 'STM CUP 2026') }} · BOSFEST Sport Management</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="{{ $activeTournament?->googleFontHref() ?? 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap' }}" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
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
<body class="bg-[#f5f7fb] text-[#101d3b] text-sm antialiased min-h-screen flex flex-col selection:bg-[var(--blue)] selection:text-white" x-data="{ navOpen: false, scrolled: false }" @scroll.window="scrolled = window.scrollY > 16">
    <header
        class="sticky top-0 z-40 text-white transition-all duration-300 border-b"
        :class="scrolled ? 'bg-[#070e1f]/90 backdrop-blur-xl border-white/10 shadow-[0_12px_36px_rgba(3,8,20,0.42)]' : 'bg-[#09132a] border-white/8'"
    >
        <div class="max-w-7xl mx-auto px-4 lg:px-6 h-[72px] flex items-center justify-between gap-4">
            <a href="{{ route('public.home') }}" class="flex items-center gap-3 group">
                @if ($activeTournament?->logoUrl())
                    <img src="{{ $activeTournament->logoUrl() }}" alt="Logo {{ $activeTournament->name }}" class="w-12 h-12 sm:w-14 sm:h-14 object-contain shrink-0 drop-shadow-[0_4px_14px_rgba(0,0,0,0.45)] transition-transform duration-300 group-hover:scale-105">
                @else
                    <div class="w-11 h-11 rounded-xl bg-[var(--blue)] grid place-items-center font-display font-extrabold text-xl tracking-wide text-white shadow-[0_6px_20px_rgba(49,93,232,0.45)] transition-transform duration-300 group-hover:scale-105">
                        B
                    </div>
                @endif
                <div class="leading-none">
                    <div class="font-display font-extrabold tracking-[0.04em] text-lg uppercase text-white group-hover:text-[#d4f653] transition-colors">
                        {{ $activeTournament->name ?? 'STM CUP 2026' }}
                    </div>
                    <div class="font-mono-tech text-[9.5px] tracking-[0.14em] text-[#8da2c9] uppercase mt-0.5">
                        BOSFEST ARENA PORTAL
                    </div>
                </div>
            </a>

            @php
                $pubLink = fn (string $r) => request()->routeIs($r)
                    ? 'bg-white text-[#070e1f] font-extrabold'
                    : 'text-[#b7c6e4] hover:text-white hover:bg-white/8 font-semibold';
            @endphp

            <nav class="hidden md:flex items-center gap-1 rounded-full bg-white/[0.04] border border-white/10 p-1 text-xs">
                <a href="{{ route('public.home') }}" class="px-3.5 py-1.5 rounded-full transition-all duration-200 {{ $pubLink('public.home') }}">Beranda</a>
                <a href="{{ route('public.schedule') }}" class="px-3.5 py-1.5 rounded-full transition-all duration-200 {{ $pubLink('public.schedule') }}">Jadwal &amp; Hasil</a>
                <a href="{{ route('public.bracket') }}" class="px-3.5 py-1.5 rounded-full transition-all duration-200 {{ $pubLink('public.bracket') }}">Bracket 36</a>
                <a href="{{ route('public.supporter') }}" class="px-3.5 py-1.5 rounded-full transition-all duration-200 {{ $pubLink('public.supporter') }}">Supporter</a>
                <a href="{{ route('public.tickets') }}" class="px-3.5 py-1.5 rounded-full transition-all duration-200 {{ $pubLink('public.tickets') }}">Tiket</a>
                <a href="{{ route('public.news') }}" class="px-3.5 py-1.5 rounded-full transition-all duration-200 {{ $pubLink('public.news') }}">Media</a>
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-1.5 rounded-full bg-[#d4f653] hover:bg-[#e1ff72] px-4 py-2 text-xs font-extrabold text-[#070e1f] transition-colors">
                        <span>Panel Panitia</span>
                        <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                    </a>
                @else
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 rounded-full bg-white/10 border border-white/15 px-4 py-2 text-xs font-bold text-white hover:bg-white hover:text-[#070e1f] transition-all duration-200">
                        <i data-lucide="shield" class="w-3.5 h-3.5"></i>
                        <span>Login Panitia</span>
                    </a>
                @endauth
                <button
                    type="button"
                    @click="navOpen = !navOpen"
                    aria-label="Toggle navigasi"
                    class="md:hidden w-9 h-9 rounded-full bg-white/10 border border-white/12 grid place-items-center text-xs font-bold hover:bg-white/20 transition cursor-pointer"
                >
                    <span x-show="!navOpen">☰</span>
                    <span x-show="navOpen" style="display:none;">✕</span>
                </button>
            </div>
        </div>

        <div
            x-show="navOpen"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            style="display:none;"
            class="md:hidden border-t border-white/10 px-4 py-3 space-y-1 text-xs font-bold bg-[#070e1f]/98 backdrop-blur-xl"
        >
            <a href="{{ route('public.home') }}" class="block px-3.5 py-2.5 rounded-xl {{ $pubLink('public.home') }}">Live &amp; Beranda</a>
            <a href="{{ route('public.schedule') }}" class="block px-3.5 py-2.5 rounded-xl {{ $pubLink('public.schedule') }}">Jadwal &amp; Hasil</a>
            <a href="{{ route('public.bracket') }}" class="block px-3.5 py-2.5 rounded-xl {{ $pubLink('public.bracket') }}">Bracket 36 Besar</a>
            <a href="{{ route('public.supporter') }}" class="block px-3.5 py-2.5 rounded-xl {{ $pubLink('public.supporter') }}">Best Supporter</a>
            <a href="{{ route('public.tickets') }}" class="block px-3.5 py-2.5 rounded-xl {{ $pubLink('public.tickets') }}">Booking Tiket</a>
            <a href="{{ route('public.news') }}" class="block px-3.5 py-2.5 rounded-xl {{ $pubLink('public.news') }}">Berita &amp; Galeri</a>
        </div>

        <div class="scroll-progress-bar" data-scroll-progress></div>
    </header>

    @isset($hero)
        {{ $hero }}
    @endisset

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 lg:px-6 py-10 sm:py-12">
        @if (session('toast'))
            <x-ui.alert variant="success" class="mb-6">{{ session('toast') }}</x-ui.alert>
        @endif

        {{ $slot }}
    </main>

    <footer class="bg-[#070e1f] text-[#96a9cc] text-xs mt-16 border-t border-white/10">
        <div class="max-w-7xl mx-auto px-4 lg:px-6 py-12">
            <div class="grid grid-cols-1 md:grid-cols-[1.5fr_1fr_1fr] gap-10 pb-9 border-b border-white/10">
                <div>
                    <div class="flex items-center gap-3.5 mb-3.5">
                        @if ($activeTournament?->logoUrl())
                            <img src="{{ $activeTournament->logoUrl() }}" alt="Logo {{ $activeTournament->name }}" class="w-12 h-12 object-contain shrink-0 drop-shadow-[0_4px_12px_rgba(0,0,0,0.45)]">
                        @else
                            <div class="w-10 h-10 rounded-xl bg-[var(--blue)] grid place-items-center font-display font-extrabold text-white text-lg">B</div>
                        @endif
                        <div>
                            <div class="font-display text-white font-extrabold tracking-wide uppercase text-xl leading-none">{{ $activeTournament->name ?? 'STM CUP 2026' }}</div>
                            <div class="font-mono-tech text-[10px] uppercase tracking-[0.14em] text-[#758bb8] mt-0.5">BOSFEST Sport Management</div>
                        </div>
                    </div>
                    <p class="text-[#96a9cc] leading-relaxed max-w-md">
                        {{ $activeTournament->subtitle ?? 'Kejuaraan Futsal Antar SMP/MTs Sederajat · SMK Negeri 2 Garut' }}.
                        Portal resmi skor langsung, bagan knockout 36 besar, klasemen Best Supporter, dan pemesanan tiket penonton.
                    </p>
                </div>

                <div>
                    <div class="font-mono-tech text-white font-bold text-[10px] uppercase tracking-[0.18em] mb-4">Navigasi Portal</div>
                    <ul class="space-y-2.5">
                        <li><a href="{{ route('public.schedule') }}" class="hover:text-[#d4f653] transition-colors">Jadwal &amp; Hasil Pertandingan</a></li>
                        <li><a href="{{ route('public.bracket') }}" class="hover:text-[#d4f653] transition-colors">Bagan Knockout 36 Besar</a></li>
                        <li><a href="{{ route('public.supporter') }}" class="hover:text-[#d4f653] transition-colors">Klasemen Best Supporter</a></li>
                        <li><a href="{{ route('public.tickets') }}" class="hover:text-[#d4f653] transition-colors">Booking Tiket Fisik</a></li>
                    </ul>
                </div>

                <div>
                    <div class="font-mono-tech text-white font-bold text-[10px] uppercase tracking-[0.18em] mb-4">Arena &amp; Verifikasi</div>
                    <ul class="space-y-2.5 text-[#96a9cc]">
                        <li class="flex items-center gap-2.5">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5 text-[#d4f653] shrink-0"></i>
                            <span>Lapangan Utama SMK Negeri 2 Garut</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <i data-lucide="newspaper" class="w-3.5 h-3.5 text-blue-400 shrink-0"></i>
                            <a href="{{ route('public.news') }}" class="hover:text-white transition-colors">Pengumuman &amp; Galeri Resmi</a>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5 text-emerald-400 shrink-0"></i>
                            <span>Data terverifikasi Match Commissioner</span>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px] text-[#758bb8]">
                <div>&copy; {{ date('Y') }} <strong class="text-white">{{ $activeTournament->name ?? 'STM CUP 2026' }}</strong> · All rights reserved.</div>
                <div class="flex flex-wrap items-center justify-center sm:justify-end gap-x-4 gap-y-2">
                    <div class="font-mono-tech text-[10px] uppercase tracking-[0.12em]">
                        Powered by <strong class="text-white">BOSFEST Sport Management</strong>
                    </div>
                    <span class="hidden sm:inline-block h-3.5 w-px bg-white/15" aria-hidden="true"></span>
                    <a
                        href="https://nadirlabs.net"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="group inline-flex items-center gap-2 font-mono-tech text-[10px] uppercase tracking-[0.12em] text-[#8da2c9] hover:text-white transition-colors"
                        title="Dibuat oleh Nadir Labs — nadirlabs.net"
                    >
                        <span>Built by</span>
                        <img
                            src="{{ asset('images/nadir-logo.png') }}"
                            alt="Nadir Labs"
                            class="h-3.5 w-auto object-contain opacity-90 group-hover:opacity-100 transition-opacity"
                            loading="lazy"
                        >
                        <span class="text-[#758bb8] group-hover:text-[#d4f653] transition-colors lowercase tracking-[0.06em]">nadirlabs.net</span>
                        <i data-lucide="arrow-up-right" class="w-3 h-3 text-[#758bb8] group-hover:text-[#d4f653] transition-colors"></i>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    @livewireScripts
    <script>
        document.addEventListener('DOMContentLoaded', () => window.lucide && window.lucide.createIcons());
        document.addEventListener('livewire:init', () => {
            Livewire.hook('morph.updated', () => setTimeout(() => window.lucide && window.lucide.createIcons(), 20));
        });
    </script>
</body>
</html>
