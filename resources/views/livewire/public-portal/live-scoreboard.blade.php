<div wire:poll.5s class="space-y-8">
    @if ($liveMatches->isNotEmpty())
        <section class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <div class="inline-flex items-center gap-2 font-mono-tech text-[10px] font-bold uppercase tracking-[0.16em] text-red-600 mb-1.5">
                        <span class="relative flex h-2.5 w-2.5 live-radar">
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-500"></span>
                        </span>
                        <span>Siaran Langsung · {{ $liveMatches->count() }} Laga Aktif</span>
                    </div>
                    <h2 class="font-display font-extrabold uppercase text-3xl sm:text-4xl text-[#070e1f] tracking-tight leading-none">
                        Pertandingan Sedang Berlangsung
                    </h2>
                </div>
                <span class="font-mono-tech text-[10px] uppercase tracking-[0.12em] text-[#64748b] inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white border border-[#e2e8f2]">
                    <i data-lucide="radio" class="w-3.5 h-3.5 text-[var(--blue)]"></i>
                    Sync otomatis 5 detik
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($liveMatches as $m)
                    @php
                        $isLive = $m->status === \App\Enums\MatchStatus::LIVE;
                    @endphp
                    <div
                        data-tilt-card
                        data-tilt-max="3"
                        class="tilt-card relative rounded-2xl bg-[#070e1f] text-white p-5 sm:p-6 border border-white/12 overflow-hidden shadow-[0_20px_45px_rgba(7,14,31,0.16)]"
                    >
                        <div class="relative z-10">
                            <div class="flex items-center justify-between text-[11px] mb-5">
                                <span class="inline-flex items-center gap-2 font-mono-tech">
                                    <span class="px-2 py-0.5 rounded bg-white/10 text-[#d4f653] font-bold">#{{ $m->match_number }}</span>
                                    <span class="text-[#9cb2d8] uppercase tracking-wider text-[10px]">{{ $m->phase->label() }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-mono-tech text-[10px] font-bold {{ $isLive ? 'bg-red-500/20 text-red-200 ring-1 ring-red-400/40' : 'bg-amber-500/20 text-amber-200 ring-1 ring-amber-400/40' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isLive ? 'bg-red-400 animate-pulse' : 'bg-amber-300' }}"></span>
                                    {{ $isLive ? 'LIVE' : 'JEDA' }} · {{ $m->formattedTimer() }}
                                </span>
                            </div>

                            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 my-2">
                                <div class="flex flex-col items-end text-right min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-white/8 border border-white/12 grid place-items-center font-display font-extrabold text-sm text-white mb-2">
                                        {{ $m->homeTeam?->initials() ?? 'HM' }}
                                    </div>
                                    <div class="font-bold text-xs sm:text-sm leading-snug text-white line-clamp-2">
                                        {{ $m->teamDisplayName('home') }}
                                    </div>
                                </div>

                                <div class="flex items-center gap-2.5 rounded-2xl bg-[#0e1b38] border border-white/12 px-4 py-2.5">
                                    <span class="font-display text-4xl sm:text-5xl font-extrabold leading-none text-white">{{ $m->home_score }}</span>
                                    <span class="text-white/30 font-display text-2xl font-bold">:</span>
                                    <span class="font-display text-4xl sm:text-5xl font-extrabold leading-none text-[#d4f653]">{{ $m->away_score }}</span>
                                </div>

                                <div class="flex flex-col items-start text-left min-w-0">
                                    <div class="w-10 h-10 rounded-xl bg-[var(--blue)]/25 border border-[var(--blue)]/40 grid place-items-center font-display font-extrabold text-sm text-blue-200 mb-2">
                                        {{ $m->awayTeam?->initials() ?? 'AW' }}
                                    </div>
                                    <div class="font-bold text-xs sm:text-sm leading-snug text-white line-clamp-2">
                                        {{ $m->teamDisplayName('away') }}
                                    </div>
                                </div>
                            </div>

                            <div class="mt-5 pt-3.5 border-t border-white/10 flex items-center justify-between font-mono-tech text-[10px] text-[#8ea5cf] uppercase tracking-wider">
                                <span class="inline-flex items-center gap-1.5">
                                    <i data-lucide="clock-3" class="w-3.5 h-3.5 text-[#d4f653]"></i>
                                    {{ $m->stage->label() }}
                                </span>
                                <span class="inline-flex items-center gap-1.5 truncate">
                                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-blue-300"></i>
                                    {{ $m->venue ?: 'Lapangan Utama SMKN 2 Garut' }}
                                </span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    @if ($recentResults->isNotEmpty())
        <section class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <div class="inline-flex items-center gap-1.5 font-mono-tech text-[10px] font-bold uppercase tracking-[0.16em] text-[var(--green)] mb-1">
                        <i data-lucide="badge-check" class="w-3.5 h-3.5"></i>
                        <span>Skor Resmi Terverifikasi</span>
                    </div>
                    <h2 class="font-display font-extrabold uppercase text-3xl sm:text-4xl text-[#070e1f] tracking-tight leading-none">
                        Hasil Pertandingan Terbaru
                    </h2>
                </div>
                <a href="{{ route('public.schedule') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#070e1f] hover:text-[var(--blue)] transition-colors">
                    <span>Lihat semua hasil</span>
                    <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($recentResults as $m)
                    @php
                        $homeWon = $m->winner_team_id && $m->winner_team_id === $m->home_team_id;
                        $awayWon = $m->winner_team_id && $m->winner_team_id === $m->away_team_id;
                    @endphp
                    <div class="group rounded-2xl border border-[#e0e6f0] bg-white hover:border-[#070e1f] p-5 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-[0_14px_32px_-16px_rgba(7,14,31,0.18)]">
                        <div class="flex items-center justify-between font-mono-tech text-[10px] text-[#64748b] mb-4">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="text-[var(--blue)] font-bold">#{{ $m->match_number }}</span>
                                <span>· {{ $m->phase->label() }}</span>
                            </span>
                            <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold border border-emerald-200/70">FT · RESMI</span>
                        </div>

                        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2.5">
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold truncate {{ $homeWon ? 'text-[#070e1f]' : 'text-[#64748b]' }}">
                                    {{ $m->teamDisplayName('home') }}
                                </div>
                                @if ($homeWon)
                                    <span class="font-mono-tech text-[10px] font-bold text-[var(--green)]">LOLOS →</span>
                                @endif
                            </div>

                            <div class="px-3 py-1.5 rounded-xl bg-[#070e1f] text-white font-display text-xl font-extrabold leading-none tracking-wide shrink-0">
                                {{ $m->home_score }} - {{ $m->away_score }}
                            </div>

                            <div class="min-w-0 text-right">
                                <div class="text-xs font-extrabold truncate {{ $awayWon ? 'text-[#070e1f]' : 'text-[#64748b]' }}">
                                    {{ $m->teamDisplayName('away') }}
                                </div>
                                @if ($awayWon)
                                    <span class="font-mono-tech text-[10px] font-bold text-[var(--green)]">← LOLOS</span>
                                @endif
                            </div>
                        </div>

                        @if ($m->pen_home > 0 || $m->pen_away > 0)
                            <div class="mt-3 pt-2.5 border-t border-[#edf1f8] font-mono-tech text-[10px] text-center font-bold text-[#a86e13]">
                                ADU PENALTI: {{ $m->pen_home }} – {{ $m->pen_away }}
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endif
</div>
