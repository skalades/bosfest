@props([
    'tournament' => null,
    'featuredMatch' => null,
    'upcoming' => collect(),
    'stats' => [],
])

@php
    $tournamentName = $tournament->name ?? 'STM CUP 2026';
    $tournamentSubtitle = $tournament->subtitle ?? 'Kejuaraan Futsal Antar SMP/MTs Sederajat · SMK Negeri 2 Garut';

    $headlineCollection = collect();
    if ($featuredMatch) {
        $headlineCollection->push($featuredMatch);
    }
    foreach ($upcoming as $item) {
        if (! $headlineCollection->contains('id', $item->id)) {
            $headlineCollection->push($item);
        }
        if ($headlineCollection->count() >= 5) {
            break;
        }
    }

    $headlineMatches = $headlineCollection->map(function ($m) {
        $isLive = in_array($m->status, [\App\Enums\MatchStatus::LIVE, \App\Enums\MatchStatus::PAUSED], true);
        return [
            'number' => $m->match_number,
            'phase' => $m->phase->label(),
            'is_live' => $isLive,
            'has_played' => $m->hasPlayed(),
            'timer' => $isLive ? $m->formattedTimer() : null,
            'home_name' => $m->teamDisplayName('home'),
            'home_code' => $m->homeTeam?->initials() ?? 'HM',
            'home_meta' => $m->homeTeam?->pool_number ? 'Pool '.$m->homeTeam->pool_number : ($m->home_source_type === 'slot' ? 'Posisi '.$m->home_source_ref : 'Home'),
            'away_name' => $m->teamDisplayName('away'),
            'away_code' => $m->awayTeam?->initials() ?? 'AW',
            'away_meta' => $m->awayTeam?->pool_number ? 'Pool '.$m->awayTeam->pool_number : ($m->away_source_type === 'slot' ? 'Posisi '.$m->away_source_ref : 'Away'),
            'home_score' => (int) $m->home_score,
            'away_score' => (int) $m->away_score,
            'date' => $m->scheduled_date ? $m->scheduled_date->format('d M Y') : 'Jadwal menyusul',
            'time' => $m->start_time ? $m->start_time.' '.$m->timezoneLabel() : 'Waktu menyusul',
            'venue' => $m->venue ?: 'Lapangan Utama SMKN 2 Garut',
            'schedule_url' => route('public.schedule', ['q' => '#'.$m->match_number]),
            'ticket_url' => route('public.tickets'),
        ];
    })->values();
@endphp

<section class="editorial-arena relative text-white overflow-hidden border-b border-white/10">
    {{-- Crisp Architectural Court Grid Backdrop --}}
    <div class="arena-grid-overlay pointer-events-none absolute inset-0"></div>

    <div class="relative z-10 max-w-7xl mx-auto px-4 lg:px-6 pt-10 pb-12 lg:pt-14 lg:pb-16">
        <div class="grid grid-cols-1 lg:grid-cols-[1.02fr_0.98fr] gap-8 lg:gap-10 items-center">
            {{-- Left Column: Athletic Editorial Headline, CTAs & Broadcast Telemetry --}}
            <div class="relative z-20">
                <div class="flex flex-wrap items-center gap-3 font-mono-tech text-[11px] uppercase tracking-[0.14em] text-[#98add4] mb-5" data-reveal>
                    <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-white/[0.06] border border-white/10 text-white">
                        KNOCKOUT 36 BESAR
                    </span>
                    @if (($stats['live_matches'] ?? 0) > 0)
                        <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-red-500/15 border border-red-400/30 text-red-200 font-bold">
                            <span class="relative flex h-2 w-2 live-radar">
                                <span class="relative inline-flex rounded-full h-2 w-2 bg-red-400"></span>
                            </span>
                            {{ $stats['live_matches'] }} LAGA LIVE
                        </span>
                    @else
                        <span class="text-[#7c92bd]">MATCH #109 — #144</span>
                    @endif
                </div>

                <h1
                    class="font-display font-extrabold uppercase text-[3.5rem] sm:text-[4.6rem] lg:text-[5.5rem] leading-[0.9] tracking-[-0.01em] text-white"
                    data-reveal
                    style="--reveal-delay: 50ms;"
                >
                    {{ $tournamentName }}
                </h1>

                <p class="text-base sm:text-lg font-semibold text-[#dbe5f7] mt-4 leading-snug max-w-xl" data-reveal style="--reveal-delay: 100ms;">
                    {{ $tournamentSubtitle }}.
                </p>

                <p class="text-xs sm:text-sm text-[#8fa4cb] mt-2.5 leading-relaxed max-w-lg" data-reveal style="--reveal-delay: 140ms;">
                    Ikuti skor langsung babak gugur, telusuri bagan 36 besar secara interaktif, pantau klasemen Best Supporter, dan amankan tiket tribun langsung dari portal resmi.
                </p>

                {{-- Primary Action Row --}}
                <div class="flex flex-wrap items-center gap-3 mt-7" data-reveal style="--reveal-delay: 190ms;">
                    <a
                        href="{{ route('public.bracket') }}"
                        class="group inline-flex items-center gap-2.5 rounded-full bg-[#d4f653] hover:bg-[#e1ff70] text-[#070e1f] px-6 py-3 text-xs sm:text-sm font-extrabold transition-all duration-150 active:scale-[0.98]"
                    >
                        <span>Buka Bracket 36 Besar</span>
                        <i data-lucide="arrow-right" class="w-4 h-4 transition-transform duration-150 group-hover:translate-x-0.5"></i>
                    </a>

                    <a
                        href="{{ route('public.tickets') }}"
                        class="inline-flex items-center gap-2 rounded-full bg-[var(--blue)] hover:bg-[#284fd4] text-white px-5 py-3 text-xs sm:text-sm font-bold transition-colors duration-150"
                    >
                        <i data-lucide="ticket" class="w-4 h-4"></i>
                        <span>Booking Tiket</span>
                    </a>

                    <a
                        href="{{ route('public.schedule') }}"
                        class="inline-flex items-center gap-2 rounded-full border border-white/20 hover:border-white/45 hover:bg-white/5 px-5 py-3 text-xs sm:text-sm font-semibold text-white transition-colors duration-150"
                    >
                        <span>Jadwal &amp; Hasil</span>
                    </a>
                </div>

                {{-- Hairline Architectural Telemetry Ledger --}}
                <dl class="mt-9 pt-6 border-t border-white/12 grid grid-cols-2 sm:grid-cols-4 gap-5" data-reveal style="--reveal-delay: 240ms;">
                    <div>
                        <dt class="font-mono-tech text-[10px] uppercase tracking-[0.14em] text-[#7c92bd]">Tim Peserta</dt>
                        <dd class="font-display text-3xl sm:text-4xl font-extrabold text-white tracking-tight mt-0.5 leading-none" data-counter="{{ $stats['teams'] ?? 36 }}">{{ $stats['teams'] ?? 36 }}</dd>
                    </div>
                    <div class="sm:border-l sm:border-white/10 sm:pl-5">
                        <dt class="font-mono-tech text-[10px] uppercase tracking-[0.14em] text-[#7c92bd]">Total Laga</dt>
                        <dd class="font-display text-3xl sm:text-4xl font-extrabold text-white tracking-tight mt-0.5 leading-none" data-counter="{{ $stats['total_matches'] ?? 36 }}">{{ $stats['total_matches'] ?? 36 }}</dd>
                    </div>
                    <div class="sm:border-l sm:border-white/10 sm:pl-5">
                        <dt class="font-mono-tech text-[10px] uppercase tracking-[0.14em] text-[#7c92bd]">Gol Tercetak</dt>
                        <dd class="font-display text-3xl sm:text-4xl font-extrabold text-[#d4f653] tracking-tight mt-0.5 leading-none" data-counter="{{ $stats['total_goals'] ?? 0 }}">{{ $stats['total_goals'] ?? 0 }}</dd>
                    </div>
                    <div class="sm:border-l sm:border-white/10 sm:pl-5">
                        <dt class="font-mono-tech text-[10px] uppercase tracking-[0.14em] text-[#7c92bd]">Progres</dt>
                        <dd class="font-display text-3xl sm:text-4xl font-extrabold text-white tracking-tight mt-0.5 leading-none" data-counter="{{ $stats['progress_percent'] ?? 0 }}" data-suffix="%">{{ $stats['progress_percent'] ?? 0 }}%</dd>
                    </div>
                </dl>
            </div>

            {{-- Right Column: Interactive 3D Futsal Arena Stage + Floating Matchday Dock --}}
            <div class="relative" data-reveal style="--reveal-delay: 110ms;">
                {{-- Interactive Three.js 3D Futsal Stage --}}
                <div class="relative rounded-3xl border border-white/12 bg-[#0a142c]/85 overflow-hidden shadow-[0_28px_70px_rgba(2,6,18,0.65)]">
                    {{-- Top Arena Telemetry HUD --}}
                    <div class="absolute top-3.5 left-4 right-4 z-20 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
                        <div class="inline-flex items-center gap-2 rounded-full bg-[#070e1f]/75 backdrop-blur-md border border-white/12 px-3 py-1 font-mono-tech text-[10px] uppercase tracking-[0.12em] text-[#b9cae8]">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#d4f653]"></span>
                            <span>3D ARENA INTERAKTIF</span>
                        </div>

                        <div
                            data-arena-goal-badge
                            class="opacity-0 scale-90 transition-all duration-200 inline-flex items-center gap-1.5 rounded-full bg-[#d4f653] text-[#070e1f] px-3 py-1 font-mono-tech text-[10px] font-extrabold uppercase tracking-[0.14em] shadow-[0_6px_20px_rgba(212,246,83,0.4)]"
                        >
                            <span>GOAL!</span>
                            <span class="opacity-45">·</span>
                            <span data-arena-goal-count>0</span>
                        </div>

                        <div class="hidden sm:inline-flex items-center gap-1.5 rounded-full bg-[#070e1f]/75 backdrop-blur-md border border-white/12 px-3 py-1 font-mono-tech text-[10px] text-[#8ea5cf]">
                            <i data-lucide="move-3d" class="w-3 h-3 text-[#d4f653]"></i>
                            <span>Geser putar · Klik tendang</span>
                        </div>
                    </div>

                    {{-- Real-Time 3D WebGL Canvas Mount --}}
                    <div
                        data-arena-3d
                        data-arena-live="{{ ($stats['live_matches'] ?? 0) > 0 ? 'true' : 'false' }}"
                        data-arena-logo="{{ $tournament?->logoUrl() ?? '' }}"
                        class="arena-3d-viewport w-full h-[300px] sm:h-[350px] lg:h-[370px]"
                        role="img"
                        aria-label="Visualisasi 3D interaktif lapangan dan bola futsal STM CUP"
                    >
                        {{-- Subtle fallback linework visible before WebGL mounts or if unsupported --}}
                        <svg
                            data-arena-fallback
                            viewBox="0 0 640 360"
                            fill="none"
                            aria-hidden="true"
                            class="pointer-events-none absolute inset-0 w-full h-full opacity-[0.06]"
                        >
                            <rect x="44" y="40" width="552" height="280" stroke="#ffffff" stroke-width="1.5" />
                            <line x1="320" y1="40" x2="320" y2="320" stroke="#ffffff" stroke-width="1.5" />
                            <circle cx="320" cy="180" r="56" stroke="#ffffff" stroke-width="1.5" />
                        </svg>
                    </div>

                    {{-- Bottom Interactive 3D Camera & Kick Controls --}}
                    <div class="px-4 py-3 border-t border-white/10 bg-[#070e1f]/80 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5" role="group" aria-label="Pilihan sudut kamera 3D">
                            <button
                                type="button"
                                data-arena-view="broadcast"
                                aria-pressed="true"
                                class="arena-hud-btn is-active rounded-full px-3 py-1 font-mono-tech text-[10px] uppercase tracking-wider cursor-pointer"
                            >
                                Broadcast
                            </button>
                            <button
                                type="button"
                                data-arena-view="tactical"
                                aria-pressed="false"
                                class="arena-hud-btn rounded-full px-3 py-1 font-mono-tech text-[10px] uppercase tracking-wider cursor-pointer"
                            >
                                Taktikal
                            </button>
                            <button
                                type="button"
                                data-arena-view="ball"
                                aria-pressed="false"
                                class="arena-hud-btn rounded-full px-3 py-1 font-mono-tech text-[10px] uppercase tracking-wider cursor-pointer"
                            >
                                Bola
                            </button>
                        </div>

                        <button
                            type="button"
                            data-arena-kick
                            class="inline-flex items-center gap-1.5 rounded-full bg-white/10 hover:bg-[#d4f653] hover:text-[#070e1f] border border-white/15 px-3.5 py-1 font-mono-tech text-[10px] font-bold uppercase tracking-wider text-white transition-colors cursor-pointer"
                        >
                            <i data-lucide="zap" class="w-3 h-3"></i>
                            <span>Tendang Bola</span>
                        </button>
                    </div>
                </div>

                {{-- Compact High-Contrast Matchday Broadcast Dock --}}
                <div
                    x-data="{
                        tab: 'matches',
                        idx: 0,
                        items: {{ \Illuminate\Support\Js::from($headlineMatches) }},
                        get current() { return this.items[this.idx] || {}; },
                        init() { this.$nextTick(() => window.lucide && window.lucide.createIcons()); },
                        prev() { if (this.items.length > 1) this.idx = (this.idx - 1 + this.items.length) % this.items.length; },
                        next() { if (this.items.length > 1) this.idx = (this.idx + 1) % this.items.length; }
                    }"
                    data-tilt-card
                    data-tilt-max="3"
                    class="tilt-card mt-4 rounded-2xl bg-[#0e1b38]/95 border border-white/12 text-white shadow-[0_18px_40px_rgba(2,6,18,0.45)] overflow-hidden"
                >
                    <div class="px-4 py-2.5 border-b border-white/10 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-4 text-[11px] font-bold">
                            <button
                                type="button"
                                @click="tab = 'matches'"
                                :class="tab === 'matches' ? 'text-[#d4f653]' : 'text-[#8ea5cf] hover:text-white'"
                                class="transition-colors cursor-pointer uppercase tracking-wider font-mono-tech"
                            >
                                Jadwal Sorotan
                            </button>
                            <button
                                type="button"
                                @click="tab = 'rules'"
                                :class="tab === 'rules' ? 'text-[#d4f653]' : 'text-[#8ea5cf] hover:text-white'"
                                class="transition-colors cursor-pointer uppercase tracking-wider font-mono-tech"
                            >
                                Format Laga
                            </button>
                        </div>

                        <div x-show="tab === 'matches' && items.length > 1" class="flex items-center gap-1.5">
                            <span class="font-mono-tech text-[10px] text-[#8ea5cf]" x-text="(idx + 1) + '/' + items.length"></span>
                            <button
                                type="button"
                                @click="prev()"
                                aria-label="Laga sebelumnya"
                                class="w-6 h-6 rounded-full border border-white/15 hover:border-white/40 text-[#c6d4ee] hover:text-white grid place-items-center transition-colors cursor-pointer"
                            >
                                <i data-lucide="chevron-left" class="w-3.5 h-3.5"></i>
                            </button>
                            <button
                                type="button"
                                @click="next()"
                                aria-label="Laga berikutnya"
                                class="w-6 h-6 rounded-full border border-white/15 hover:border-white/40 text-[#c6d4ee] hover:text-white grid place-items-center transition-colors cursor-pointer"
                            >
                                <i data-lucide="chevron-right" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Tab 1: Featured Match Switcher --}}
                    <div x-show="tab === 'matches'" class="p-4">
                        <div x-show="items.length > 0">
                            <div class="flex items-center justify-between gap-2 text-[11px] mb-3">
                                <div class="flex items-center gap-2 font-mono-tech">
                                    <span class="font-bold text-[#d4f653]" x-text="'#' + (current.number || '')"></span>
                                    <span class="text-white/25">/</span>
                                    <span class="text-[#b8c8e6]" x-text="current.phase || ''"></span>
                                </div>
                                <span
                                    x-show="current.is_live"
                                    style="display:none;"
                                    class="font-mono-tech text-[10px] font-bold text-red-300"
                                    x-text="'● LIVE ' + (current.timer || '')"
                                ></span>
                                <span
                                    x-show="!current.is_live"
                                    class="font-mono-tech text-[10px] text-[#8ea5cf]"
                                    x-text="(current.date || '') + ' · ' + (current.time || '')"
                                ></span>
                            </div>

                            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 py-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-xl bg-white/10 border border-white/12 font-display font-extrabold text-sm text-white grid place-items-center shrink-0" x-text="current.home_code || 'HM'"></div>
                                    <div class="min-w-0">
                                        <div class="text-xs sm:text-sm font-extrabold text-white truncate" x-text="current.home_name || ''"></div>
                                        <div class="font-mono-tech text-[10px] text-[#8399c2] truncate" x-text="current.home_meta || ''"></div>
                                    </div>
                                </div>

                                <div class="px-1 text-center shrink-0">
                                    <div x-show="current.is_live || current.has_played" style="display:none;" class="px-3 py-1 rounded-lg bg-[#070e1f] border border-white/12 font-display font-extrabold text-2xl leading-none text-white">
                                        <span x-text="current.home_score ?? 0"></span>
                                        <span class="text-white/30 mx-0.5">:</span>
                                        <span x-text="current.away_score ?? 0"></span>
                                    </div>
                                    <div x-show="!current.is_live && !current.has_played" class="px-2.5 py-1 rounded-md bg-white/[0.06] border border-white/10 font-mono-tech text-[10px] font-bold tracking-widest text-[#d4f653]">
                                        VS
                                    </div>
                                </div>

                                <div class="flex items-center justify-end gap-2.5 min-w-0 text-right">
                                    <div class="min-w-0">
                                        <div class="text-xs sm:text-sm font-extrabold text-white truncate" x-text="current.away_name || ''"></div>
                                        <div class="font-mono-tech text-[10px] text-[#8399c2] truncate" x-text="current.away_meta || ''"></div>
                                    </div>
                                    <div class="w-9 h-9 rounded-xl bg-[var(--blue)]/25 border border-[var(--blue)]/40 font-display font-extrabold text-sm text-blue-200 grid place-items-center shrink-0" x-text="current.away_code || 'AW'"></div>
                                </div>
                            </div>

                            <div class="mt-3 pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                <div class="flex items-center gap-1" x-show="items.length > 1">
                                    <template x-for="(m, i) in items" :key="m.number">
                                        <button
                                            type="button"
                                            @click="idx = i"
                                            :class="idx === i ? 'bg-[#d4f653] text-[#070e1f]' : 'bg-white/8 text-[#9cb0d5] hover:bg-white/15'"
                                            class="px-2 py-0.5 rounded font-mono-tech text-[10px] font-bold transition-colors cursor-pointer"
                                            x-text="'#' + m.number"
                                        ></button>
                                    </template>
                                </div>

                                <a
                                    :href="current.ticket_url || '{{ route('public.tickets') }}'"
                                    class="inline-flex items-center gap-1.5 text-[11px] font-bold text-[#d4f653] hover:text-white transition-colors ml-auto"
                                >
                                    <span>Pesan Tiket Laga Ini</span>
                                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                                </a>
                            </div>
                        </div>
                    </div>

                    {{-- Tab 2: Official Match Rules --}}
                    <div x-show="tab === 'rules'" style="display:none;" class="p-4">
                        <dl class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                            <div class="rounded-xl bg-white/[0.04] border border-white/8 p-2.5">
                                <dt class="font-mono-tech text-[10px] text-[#8399c2] uppercase">Durasi</dt>
                                <dd class="font-display font-extrabold text-lg text-white mt-0.5">2 × {{ $tournament->half_duration ?? 20 }} Mnt</dd>
                            </div>
                            <div class="rounded-xl bg-white/[0.04] border border-white/8 p-2.5">
                                <dt class="font-mono-tech text-[10px] text-[#8399c2] uppercase">Istirahat</dt>
                                <dd class="font-display font-extrabold text-lg text-white mt-0.5">{{ $tournament->break_duration ?? 10 }} Menit</dd>
                            </div>
                            <div class="rounded-xl bg-white/[0.04] border border-white/8 p-2.5">
                                <dt class="font-mono-tech text-[10px] text-[#8399c2] uppercase">Extra Time</dt>
                                <dd class="font-display font-extrabold text-lg text-white mt-0.5">{{ $tournament->extra_duration ?? 5 }} Menit</dd>
                            </div>
                            <div class="rounded-xl bg-white/[0.04] border border-white/8 p-2.5">
                                <dt class="font-mono-tech text-[10px] text-[#8399c2] uppercase">Penalti</dt>
                                <dd class="font-display font-extrabold text-lg text-white mt-0.5">{{ $tournament->penalty_kickers ?? 3 }} Penendang</dd>
                            </div>
                            <div class="col-span-2 rounded-xl bg-white/[0.04] border border-white/8 p-2.5">
                                <dt class="font-mono-tech text-[10px] text-[#8399c2] uppercase">Format Turnamen</dt>
                                <dd class="font-display font-extrabold text-lg text-[#d4f653] mt-0.5">Knockout 36 Besar (#109–#144)</dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
