@props(['tournament' => null])

<section
    class="editorial-arena relative rounded-3xl text-white p-6 sm:p-10 lg:p-12 border border-white/12 overflow-hidden shadow-[0_24px_60px_rgba(7,14,31,0.22)]"
    data-reveal
>
    <div class="arena-grid-overlay pointer-events-none absolute inset-0 opacity-75"></div>

    <div class="relative z-10 grid grid-cols-1 lg:grid-cols-[1.25fr_0.75fr] gap-8 items-center">
        <div>
            <p class="font-mono-tech text-[10px] font-bold uppercase tracking-[0.2em] text-[#d4f653] mb-3">
                Dukung Tim Sekolahmu di Tribun
            </p>
            <h2 class="font-display font-extrabold uppercase text-4xl sm:text-5xl tracking-tight leading-[0.95] text-white">
                Amankan Tiket Pertandingan {{ $tournament->name ?? 'STM CUP 2026' }}
            </h2>
            <p class="text-xs sm:text-sm text-[#9cb2d8] mt-3.5 leading-relaxed max-w-xl">
                Lakukan pemesanan tiket fisik secara online untuk menghindari antrean loket, lalu pantau posisi tribun sekolahmu di klasemen resmi Best Supporter.
            </p>

            <div class="flex flex-wrap items-center gap-3 mt-7">
                <a
                    href="{{ route('public.tickets') }}"
                    class="inline-flex items-center gap-2 rounded-full bg-[#d4f653] hover:bg-[#e1ff70] text-[#070e1f] px-6 py-3 text-xs sm:text-sm font-extrabold transition-colors"
                >
                    <i data-lucide="ticket" class="w-4 h-4"></i>
                    <span>Booking Tiket Sekarang</span>
                </a>

                <a
                    href="{{ route('public.supporter') }}"
                    class="inline-flex items-center gap-2 rounded-full border border-white/25 hover:border-white/50 hover:bg-white/8 px-6 py-3 text-xs sm:text-sm font-bold text-white transition-colors"
                >
                    <span>Klasemen Best Supporter</span>
                    <i data-lucide="arrow-up-right" class="w-4 h-4"></i>
                </a>
            </div>
        </div>

        {{-- Tactile 3D-Tilt Official Matchday Pass Graphic --}}
        <div class="hidden sm:block">
            <div
                data-tilt-card
                data-tilt-max="7"
                class="tilt-card rounded-2xl bg-[#0e1b38] border border-white/15 p-5 shadow-[0_20px_50px_rgba(2,6,18,0.55)]"
            >
                <div class="flex items-center justify-between gap-2 pb-4">
                    <div>
                        <div class="font-mono-tech text-[9.5px] uppercase tracking-[0.18em] text-[#8da4ce]">Official Matchday Pass</div>
                        <div class="font-display font-extrabold uppercase text-2xl text-white tracking-wide leading-tight mt-0.5">
                            {{ $tournament->name ?? 'STM CUP 2026' }}
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-md bg-[#d4f653] text-[#070e1f] font-mono-tech text-[10px] font-bold">
                        TRIBUN
                    </span>
                </div>

                <div class="ticket-stub-divider my-3"></div>

                <div class="grid grid-cols-2 gap-3 text-[11px] py-2">
                    <div>
                        <div class="font-mono-tech text-[9px] uppercase text-[#7c92bd]">Arena</div>
                        <div class="font-bold text-white mt-0.5">SMKN 2 Garut</div>
                    </div>
                    <div class="text-right">
                        <div class="font-mono-tech text-[9px] uppercase text-[#7c92bd]">Sistem</div>
                        <div class="font-bold text-[#d4f653] mt-0.5">Knockout 36 Besar</div>
                    </div>
                </div>

                {{-- Crisp Architectural Barcode Stripes --}}
                <div class="mt-3 pt-3 border-t border-white/10 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-[3px] h-6 opacity-75" aria-hidden="true">
                        @foreach ([3, 1, 2, 4, 1, 2, 1, 3, 2, 1, 4, 1, 2, 3, 1, 2, 1, 3] as $w)
                            <span class="h-full bg-white/80 rounded-[1px]" style="width: {{ $w }}px;"></span>
                        @endforeach
                    </div>
                    <span class="font-mono-tech text-[10px] text-[#9cb2d8] tracking-widest">BOSFEST-26</span>
                </div>
            </div>
        </div>
    </div>
</section>
