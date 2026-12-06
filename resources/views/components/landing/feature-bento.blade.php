@props(['galleryPhotos' => collect()])

<section class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3" data-reveal>
        <div>
            <p class="font-mono-tech text-[10px] font-bold uppercase tracking-[0.18em] text-[var(--blue)] mb-1.5">
                02 / Portal Penonton
            </p>
            <h2 class="font-display font-extrabold uppercase text-3xl sm:text-4xl text-[#070e1f] tracking-tight leading-none">
                Semua Aksi Turnamen dalam Satu Tempat
            </h2>
        </div>
    </div>

    {{-- Asymmetric Editorial Bento Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
        {{-- 01: Featured Large Card — Interactive Bracket 36 Besar --}}
        <a
            href="{{ route('public.bracket') }}"
            data-reveal
            data-tilt-card
            data-tilt-max="4"
            class="tilt-card group md:col-span-7 relative rounded-3xl bg-[#070e1f] text-white border border-white/12 p-6 sm:p-7 flex flex-col justify-between overflow-hidden min-h-[250px]"
        >
            {{-- Architectural Bracket Wire Schematic --}}
            <svg
                viewBox="0 0 280 180"
                fill="none"
                aria-hidden="true"
                class="pointer-events-none absolute right-2 bottom-2 w-56 sm:w-64 opacity-25 group-hover:opacity-45 transition-opacity duration-300"
            >
                <path d="M10 24H82V66H10M82 45H150V115H82M10 100H82V142H10M150 80H212V132H268" stroke="#9cb7eb" stroke-width="1.5" />
                <rect x="6" y="16" width="54" height="16" rx="4" fill="#13264d" stroke="#315de8" stroke-width="1.2" />
                <rect x="6" y="58" width="54" height="16" rx="4" fill="#13264d" stroke="#315de8" stroke-width="1.2" />
                <rect x="6" y="92" width="54" height="16" rx="4" fill="#13264d" stroke="#315de8" stroke-width="1.2" />
                <rect x="6" y="134" width="54" height="16" rx="4" fill="#13264d" stroke="#315de8" stroke-width="1.2" />
                <rect x="136" y="70" width="60" height="20" rx="5" fill="#d4f653" />
                <circle cx="268" cy="132" r="5" fill="#d4f653" />
            </svg>

            <div class="relative z-10 max-w-md">
                <div class="flex items-center justify-between gap-3 mb-5">
                    <span class="font-mono-tech text-[10px] font-bold tracking-[0.16em] text-[#d4f653]">01 · MATCH #109–#144</span>
                    <span class="w-9 h-9 rounded-xl bg-white/10 border border-white/12 grid place-items-center text-white group-hover:bg-[#d4f653] group-hover:text-[#070e1f] transition-colors">
                        <i data-lucide="git-branch" class="w-4 h-4"></i>
                    </span>
                </div>

                <h3 class="font-display font-extrabold uppercase text-3xl sm:text-4xl tracking-tight leading-none text-white">
                    Bracket 36 Besar
                </h3>
                <p class="text-xs sm:text-sm text-[#9eb2d6] mt-2.5 leading-relaxed">
                    Telusuri bagan knockout interaktif dengan fitur zoom, pencarian nama sekolah, serta pelacakan jalur menuju Grand Final STM CUP.
                </p>
            </div>

            <div class="relative z-10 mt-7 inline-flex items-center gap-2 text-xs font-extrabold text-[#d4f653] group-hover:gap-3 transition-all">
                <span>Buka Bagan Interaktif</span>
                <i data-lucide="arrow-right" class="w-4 h-4"></i>
            </div>
        </a>

        {{-- 02: Tactile Matchday Ticket Stub Card --}}
        <a
            href="{{ route('public.tickets') }}"
            data-reveal
            data-tilt-card
            data-tilt-max="4.5"
            style="--reveal-delay: 70ms;"
            class="tilt-card tilt-card-light group md:col-span-5 rounded-3xl bg-white border border-[#dfe6f2] hover:border-[#070e1f] p-6 sm:p-7 flex flex-col justify-between overflow-hidden min-h-[250px]"
        >
            <div>
                <div class="flex items-center justify-between gap-3 mb-5">
                    <span class="font-mono-tech text-[10px] font-bold tracking-[0.16em] text-[var(--blue)]">02 · KODE INSTAN</span>
                    <span class="w-9 h-9 rounded-xl bg-[#f1f5fc] text-[#070e1f] group-hover:bg-[var(--blue)] group-hover:text-white grid place-items-center transition-colors">
                        <i data-lucide="ticket" class="w-4 h-4"></i>
                    </span>
                </div>

                <h3 class="font-display font-extrabold uppercase text-3xl tracking-tight leading-none text-[#070e1f]">
                    Booking Tiket Fisik
                </h3>
                <p class="text-xs sm:text-sm text-[#5b6b86] mt-2.5 leading-relaxed">
                    Pesan tiket laga pilihan secara online tanpa antre loket. Tunjukkan kode booking saat penukaran tiket fisik pada hari pertandingan.
                </p>
            </div>

            <div class="mt-6">
                <div class="ticket-stub-divider mb-4"></div>
                <div class="flex items-center justify-between">
                    <span class="font-mono-tech text-[10px] uppercase tracking-wider text-[#71809a]">LOKET SMKN 2 GARUT</span>
                    <span class="inline-flex items-center gap-1.5 text-xs font-extrabold text-[#070e1f] group-hover:text-[var(--blue)] transition-colors">
                        <span>Pesan Tiket</span>
                        <i data-lucide="arrow-right" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1"></i>
                    </span>
                </div>
            </div>
        </a>

        {{-- 03: Best Supporter Leaderboard Card --}}
        <a
            href="{{ route('public.supporter') }}"
            data-reveal
            data-tilt-card
            data-tilt-max="4"
            style="--reveal-delay: 120ms;"
            class="tilt-card tilt-card-light group md:col-span-5 rounded-3xl bg-white border border-[#dfe6f2] hover:border-[#070e1f] p-6 sm:p-7 flex flex-col justify-between min-h-[235px]"
        >
            <div>
                <div class="flex items-center justify-between gap-3 mb-4">
                    <span class="font-mono-tech text-[10px] font-bold tracking-[0.16em] text-[#64748b]">03 · 7 KATEGORI NILAI</span>
                    <span class="w-9 h-9 rounded-xl bg-[#f1f5fc] text-[#070e1f] group-hover:bg-[#070e1f] group-hover:text-[#d4f653] grid place-items-center transition-colors">
                        <i data-lucide="award" class="w-4 h-4"></i>
                    </span>
                </div>

                <h3 class="font-display font-extrabold uppercase text-3xl tracking-tight leading-none text-[#070e1f]">
                    Best Supporter
                </h3>
                <p class="text-xs sm:text-sm text-[#5b6b86] mt-2 leading-relaxed">
                    Pantau rekap penilaian koreografi, kreativitas, sportivitas, dan dukungan tribun tiap sekolah peserta secara transparan.
                </p>

                {{-- Crisp Mini Assessment Bar Motif --}}
                <div class="mt-4 flex items-center gap-1.5" aria-hidden="true">
                    <span class="h-1.5 flex-1 rounded-full bg-[#070e1f]"></span>
                    <span class="h-1.5 flex-1 rounded-full bg-[var(--blue)]"></span>
                    <span class="h-1.5 flex-1 rounded-full bg-[#070e1f]/75"></span>
                    <span class="h-1.5 flex-1 rounded-full bg-[var(--blue)]/75"></span>
                    <span class="h-1.5 flex-1 rounded-full bg-[#d4f653]"></span>
                    <span class="h-1.5 flex-1 rounded-full bg-[#cbd5e6]"></span>
                    <span class="h-1.5 flex-1 rounded-full bg-[#cbd5e6]"></span>
                </div>
            </div>

            <div class="mt-5 pt-3 border-t border-[#edf1f8] inline-flex items-center gap-1.5 text-xs font-extrabold text-[#070e1f] group-hover:text-[var(--blue)] transition-colors">
                <span>Lihat Klasemen Tribun</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1"></i>
            </div>
        </a>

        {{-- 04: Berita & Galeri Media Card --}}
        <a
            href="{{ route('public.news') }}"
            data-reveal
            data-tilt-card
            data-tilt-max="4"
            style="--reveal-delay: 170ms;"
            class="tilt-card tilt-card-light group md:col-span-7 rounded-3xl bg-white border border-[#dfe6f2] hover:border-[#070e1f] p-6 sm:p-7 flex flex-col sm:flex-row justify-between gap-6 min-h-[235px]"
        >
            <div class="flex flex-col justify-between flex-1">
                <div>
                    <div class="flex items-center gap-2.5 mb-4">
                        <span class="font-mono-tech text-[10px] font-bold tracking-[0.16em] text-[#64748b]">
                            04 · {{ $galleryPhotos->count() > 0 ? $galleryPhotos->count().'+ FOTO RESMI' : 'MEDIA & PERS' }}
                        </span>
                    </div>

                    <h3 class="font-display font-extrabold uppercase text-3xl tracking-tight leading-none text-[#070e1f]">
                        Berita &amp; Galeri Lapangan
                    </h3>
                    <p class="text-xs sm:text-sm text-[#5b6b86] mt-2 leading-relaxed">
                        Pengumuman teknis panitia, hasil resmi pertandingan, serta arsip dokumentasi lapangan STM CUP.
                    </p>
                </div>

                <div class="mt-5 pt-3 border-t border-[#edf1f8] inline-flex items-center gap-1.5 text-xs font-extrabold text-[#070e1f] group-hover:text-[var(--blue)] transition-colors">
                    <span>Jelajahi Media Resmi</span>
                    <i data-lucide="arrow-right" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-1"></i>
                </div>
            </div>

            {{-- Gallery Preview Contact Sheet --}}
            <div class="sm:w-44 shrink-0 grid grid-cols-2 gap-2 self-stretch">
                @if ($galleryPhotos->isNotEmpty())
                    @foreach ($galleryPhotos->take(4) as $photo)
                        <div class="rounded-xl overflow-hidden bg-[#edf2fa] border border-[#e2e8f2] aspect-square">
                            @if ($photo->image_path)
                                <img
                                    src="{{ $photo->imageUrl() }}"
                                    alt="{{ $photo->title ?? 'Dokumentasi STM CUP' }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                    loading="lazy"
                                >
                            @else
                                <div class="w-full h-full grid place-items-center text-[#8494b0]">
                                    <i data-lucide="camera" class="w-4 h-4"></i>
                                </div>
                            @endif
                        </div>
                    @endforeach
                @else
                    <div class="col-span-2 rounded-2xl bg-[#f3f6fc] border border-[#e0e6f0] p-4 flex flex-col items-center justify-center text-center gap-2">
                        <div class="w-10 h-10 rounded-xl bg-[#070e1f] text-[#d4f653] grid place-items-center">
                            <i data-lucide="camera" class="w-4 h-4"></i>
                        </div>
                        <span class="font-mono-tech text-[10px] uppercase tracking-wider text-[#5b6b86]">Arsip Matchday</span>
                    </div>
                @endif
            </div>
        </a>
    </div>
</section>
