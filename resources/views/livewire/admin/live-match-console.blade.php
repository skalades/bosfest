<div @if($isLive) wire:poll.2s @endif x-data="{ mobileTab: 'events', showSubInputs: false }" class="space-y-4 lg:space-y-5">
    {{-- Match Selector Toolbar --}}
    <div class="bg-white border border-[#e4e9f2] rounded-2xl p-3.5 sm:p-5 shadow-[0_1px_3px_rgba(16,29,59,0.04)] flex flex-wrap items-end justify-between gap-3 sm:gap-4">
        <div class="flex flex-wrap items-end gap-3 flex-1 min-w-0">
            <div class="w-full sm:min-w-[220px] sm:flex-1">
                <label class="adm-label">Pilih Pertandingan</label>
                <select wire:model.live="selectedMatchId" class="adm-select font-bold">
                    @forelse ($matches as $m)
                        <option value="{{ $m->id }}">
                            #{{ $m->match_number }} · {{ $m->phase->label() }} — {{ $m->teamDisplayName('home') }} vs {{ $m->teamDisplayName('away') }}
                        </option>
                    @empty
                        <option value="">Belum ada pertandingan yang ditugaskan</option>
                    @endforelse
                </select>
            </div>
            <div class="hidden lg:block w-44">
                <label class="adm-label">Fokus Operator</label>
                <select wire:model.live="operatorSide" class="adm-select font-semibold">
                    <option value="home">Fokus Home</option>
                    <option value="away">Fokus Away</option>
                </select>
            </div>
        </div>
        @if ($match)
            <div class="flex items-center gap-2 shrink-0">
                <x-ui.badge :variant="$match->statusVariant()" :dot="$isLive">{{ $match->statusLabel() }}</x-ui.badge>
                @if ($match->is_locked)
                    <x-ui.badge variant="navy">
                        <i data-lucide="lock" class="w-3 h-3"></i> Terkunci
                    </x-ui.badge>
                @endif
            </div>
        @endif
    </div>

    @if (! $match)
        <x-ui.alert variant="warning">
            Belum ada pertandingan yang ditugaskan kepada akun Anda. Minta Super Admin menetapkan nomor laga pada menu <strong>Akun &amp; Hak Akses</strong>.
        </x-ui.alert>
    @else
        @php
            $canOperate = auth()->user()->can('operate', $match);
            $canJudge = auth()->user()->can('judge', $match);
            $canReset = auth()->user()->can('reset', $match);
            $canBeReset = $match->hasResettableState();
            $locked = $match->is_locked;
            $eventCount = $match->events->count();
        @endphp

        {{-- Broadcast Architectural Scoreboard Header (Responsive & Compact on Mobile) --}}
        <section class="relative overflow-hidden bg-[#0e1a35] text-white rounded-2xl p-4 sm:p-6 lg:p-7 border border-[#1d2f58] shadow-[0_14px_34px_-16px_rgba(14,26,53,0.45)]">
            <svg viewBox="0 0 900 220" fill="none" aria-hidden="true" class="pointer-events-none absolute inset-0 w-full h-full opacity-[0.08]" preserveAspectRatio="xMidYMid slice">
                <rect x="20" y="16" width="860" height="188" stroke="#ffffff" stroke-width="1.5" />
                <line x1="450" y1="16" x2="450" y2="204" stroke="#ffffff" stroke-width="1.5" />
                <circle cx="450" cy="110" r="48" stroke="#ffffff" stroke-width="1.5" />
            </svg>

            <div class="relative z-10 text-center">
                <div class="flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-[11px] sm:text-xs text-[#a9badb] font-semibold mb-3 sm:mb-4">
                    <span class="font-extrabold text-white tabular-nums">#{{ $match->match_number }}</span>
                    <span class="text-white/25">•</span>
                    <span>{{ $match->phase->label() }}</span>
                    <span class="hidden sm:inline text-white/25">•</span>
                    <span class="hidden sm:inline tabular-nums">
                        {{ $match->scheduled_date ? $match->scheduled_date->format('d M Y') : 'Jadwal belum diatur' }}
                        {{ $match->start_time ? ' · '.$match->start_time.($match->end_time ? '–'.$match->end_time : '').' '.$match->timezoneLabel() : '' }}
                    </span>
                    <span class="text-white/25">•</span>
                    <span class="rounded-md bg-white/12 px-2 py-0.5 text-[10.5px] sm:text-[11px] font-extrabold text-white">{{ $match->stage->label() }}</span>
                </div>

                <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2.5 sm:gap-6 my-1.5 sm:my-2">
                    <div class="text-right min-w-0">
                        <div class="text-sm sm:text-2xl font-extrabold tracking-tight leading-tight line-clamp-2">{{ $match->teamDisplayName('home') }}</div>
                        <div class="text-[10px] sm:text-[10.5px] text-[#86a9ff] font-extrabold tracking-[0.16em] uppercase mt-1">HOME</div>
                    </div>

                    <div class="px-3 sm:px-6 py-2 rounded-2xl bg-white/[0.06] border border-white/10 shrink-0">
                        <div class="text-3xl sm:text-5xl font-extrabold tracking-wider tabular-nums leading-none">
                            {{ $match->home_score }} <span class="text-white/35 mx-0.5">:</span> {{ $match->away_score }}
                        </div>
                        @if ($match->pen_home > 0 || $match->pen_away > 0 || $match->stage->value === 'penalties')
                            <div class="text-[11px] sm:text-xs font-bold text-[#ffd479] mt-1.5 sm:mt-2 tabular-nums">
                                Penalti: {{ $match->pen_home }} – {{ $match->pen_away }}
                                <span class="hidden sm:inline font-normal text-[#a9badb]">({{ $match->tournament->penalty_kickers }} awal + {{ $match->tournament->extra_kickers }} tambahan)</span>
                            </div>
                        @endif
                    </div>

                    <div class="text-left min-w-0">
                        <div class="text-sm sm:text-2xl font-extrabold tracking-tight leading-tight line-clamp-2">{{ $match->teamDisplayName('away') }}</div>
                        <div class="text-[10px] sm:text-[10.5px] text-[#fda4af] font-extrabold tracking-[0.16em] uppercase mt-1">AWAY</div>
                    </div>
                </div>

                @if ($match->tournament->show_timer)
                    <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/12 px-3.5 sm:px-4 py-1.5 text-xs font-bold tabular-nums mt-3 sm:mt-4">
                        <span class="{{ $isLive ? 'adm-live-dot' : 'w-2 h-2 rounded-full bg-slate-400' }}"></span>
                        <span class="text-white font-extrabold">{{ $match->formattedTimer() }}</span>
                        <span class="text-white/30">|</span>
                        <span class="text-[#a9badb] text-[11px] sm:text-xs">{{ $match->tournament->half_duration }}m · {{ $match->tournament->break_duration }}m jeda</span>
                    </div>
                @endif
            </div>
        </section>

        {{-- =====================================================================
             DEDICATED MOBILE COURTSIDE MODE (< lg)
             ===================================================================== --}}
        <div class="lg:hidden space-y-4">
            {{-- Quick One-Tap Timer Strip for Instant Courtside Access --}}
            @if ($canOperate && ! $locked)
                <div class="grid grid-cols-3 gap-2">
                    @if (! $match->started_at)
                        <button type="button" wire:click="runAction('start')" class="col-span-2 adm-touch-event-btn bg-[#168b67] text-white shadow-xs">
                            <i data-lucide="play" class="w-4 h-4"></i>
                            <span>Mulai Kick-Off</span>
                        </button>
                    @elseif ($isLive)
                        <button type="button" wire:click="runAction('pause')" class="col-span-2 adm-touch-event-btn bg-[#edf2ff] text-[#284ec7] border border-[#d6e2ff]">
                            <i data-lucide="pause" class="w-4 h-4"></i>
                            <span>Jeda Timer</span>
                        </button>
                    @elseif ($match->status->value === 'paused')
                        <button type="button" wire:click="runAction('resume')" class="col-span-2 adm-touch-event-btn bg-[#168b67] text-white shadow-xs">
                            <i data-lucide="play" class="w-4 h-4"></i>
                            <span>Lanjutkan Timer</span>
                        </button>
                    @else
                        <div class="col-span-2 adm-touch-event-btn bg-[#f1f5fb] text-[#475569] border border-[#dce3ef] text-xs cursor-default">
                            <span>{{ $match->statusLabel() }}</span>
                        </div>
                    @endif

                    <button
                        type="button"
                        wire:click="runAction('finish')"
                        wire:confirm="Selesaikan pertandingan ini?"
                        @disabled(! $match->started_at)
                        class="adm-touch-event-btn bg-[#fff1f2] text-[#be2c38] border border-[#fecdd3]"
                    >
                        <i data-lucide="flag" class="w-4 h-4"></i>
                        <span>Selesai</span>
                    </button>
                </div>
            @endif

            {{-- 4-Tab Courtside Mode Switcher --}}
            <div class="grid grid-cols-4 gap-1 p-1 rounded-2xl bg-[#e7edf7] border border-[#dce4f2]">
                <button
                    type="button"
                    @click="mobileTab = 'events'"
                    :class="mobileTab === 'events' ? 'bg-white text-[#101d3b] shadow-xs' : 'text-[#5b6b86]'"
                    class="py-2.5 px-1 rounded-xl text-[11.5px] font-extrabold transition-all cursor-pointer"
                >
                    Aksi
                </button>
                <button
                    type="button"
                    @click="mobileTab = 'controls'"
                    :class="mobileTab === 'controls' ? 'bg-white text-[#101d3b] shadow-xs' : 'text-[#5b6b86]'"
                    class="py-2.5 px-1 rounded-xl text-[11.5px] font-extrabold transition-all cursor-pointer"
                >
                    Kontrol
                </button>
                <button
                    type="button"
                    @click="mobileTab = 'timeline'"
                    :class="mobileTab === 'timeline' ? 'bg-white text-[#101d3b] shadow-xs' : 'text-[#5b6b86]'"
                    class="py-2.5 px-1 rounded-xl text-[11.5px] font-extrabold transition-all cursor-pointer flex items-center justify-center gap-1"
                >
                    <span>Linimasa</span>
                    @if ($eventCount > 0)
                        <span class="rounded-full bg-[#0e1a35] text-white px-1.5 text-[9.5px] tabular-nums">{{ $eventCount }}</span>
                    @endif
                </button>
                <button
                    type="button"
                    @click="mobileTab = 'dsp'"
                    :class="mobileTab === 'dsp' ? 'bg-white text-[#101d3b] shadow-xs' : 'text-[#5b6b86]'"
                    class="py-2.5 px-1 rounded-xl text-[11.5px] font-extrabold transition-all cursor-pointer"
                >
                    DSP
                </button>
            </div>

            {{-- MOBILE TAB 1: AKSI (Single-Team Focused Event Recorder) --}}
            <div x-show="mobileTab === 'events'" class="space-y-3.5">
                {{-- Segmented Home / Away Team Switcher --}}
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        wire:click="$set('operatorSide', 'home')"
                        class="rounded-2xl border p-3 text-left transition-all active:scale-[0.98] cursor-pointer {{ $operatorSide === 'home' ? 'bg-[#edf2ff] border-[var(--blue)] ring-2 ring-[var(--blue)]/20' : 'bg-white border-[#e4e9f2]' }}"
                    >
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[10px] font-extrabold tracking-[0.14em] uppercase text-[#284ec7]">HOME</span>
                            <span class="text-sm font-extrabold tabular-nums text-[#101d3b]">{{ $match->home_score }}</span>
                        </div>
                        <div class="text-xs font-extrabold text-[#101d3b] truncate mt-1">{{ $match->teamDisplayName('home') }}</div>
                    </button>

                    <button
                        type="button"
                        wire:click="$set('operatorSide', 'away')"
                        class="rounded-2xl border p-3 text-left transition-all active:scale-[0.98] cursor-pointer {{ $operatorSide === 'away' ? 'bg-[#fff1f2] border-[#e11d48] ring-2 ring-[#e11d48]/15' : 'bg-white border-[#e4e9f2]' }}"
                    >
                        <div class="flex items-center justify-between gap-1">
                            <span class="text-[10px] font-extrabold tracking-[0.14em] uppercase text-[#be3b47]">AWAY</span>
                            <span class="text-sm font-extrabold tabular-nums text-[#101d3b]">{{ $match->away_score }}</span>
                        </div>
                        <div class="text-xs font-extrabold text-[#101d3b] truncate mt-1">{{ $match->teamDisplayName('away') }}</div>
                    </button>
                </div>

                @php
                    $activeSide = $operatorSide === 'away' ? 'away' : 'home';
                    $activeTeam = $activeSide === 'home' ? $match->homeTeam : $match->awayTeam;
                    $activePlayerModel = $activeSide === 'home' ? 'homePlayerId' : 'awayPlayerId';
                    $activeSecondaryModel = $activeSide === 'home' ? 'homeSecondaryPlayerId' : 'awaySecondaryPlayerId';
                    $activeNoteModel = $activeSide === 'home' ? 'refereeNoteHome' : 'refereeNoteAway';
                    $activeEventDisabled = !$canOperate || !$activeTeam || $locked || !$match->started_at || $match->is_approved || $match->status->value === 'finished';
                @endphp

                <div class="rounded-2xl bg-white border border-[#e4e9f2] p-4 shadow-[0_1px_3px_rgba(16,29,59,0.04)] space-y-3.5">
                    @if (! $match->started_at)
                        <x-ui.alert variant="info">Tekan <strong>Mulai Kick-Off</strong> terlebih dahulu untuk mengaktifkan tombol pencatatan kejadian.</x-ui.alert>
                    @endif

                    <div>
                        <label class="adm-label">Pilih Pemain ({{ strtoupper($activeSide) }})</label>
                        <select wire:model="{{ $activePlayerModel }}" @disabled(!$activeTeam) class="adm-select font-bold">
                            @if ($activeTeam)
                                @foreach ($activeTeam->players as $p)
                                    @php $susp = $suspensions[$p->id] ?? null; @endphp
                                    <option value="{{ $p->id }}">
                                        {{ $p->order_no }}. {{ $p->full_name ?: 'Belum diisi' }} · {{ $p->is_starter ? 'Utama' : 'Cadangan' }}
                                        @if ($susp)
                                            [KK:{{ $susp['yellow_cards'] }} KM:{{ $susp['red_cards'] }}{{ $susp['is_suspended'] ? ' · SANKSI' : '' }}]
                                        @endif
                                    </option>
                                @endforeach
                            @else
                                <option value="">Menunggu tim</option>
                            @endif
                        </select>
                    </div>

                    {{-- Large Thumb-Friendly 2-Column Event Pad --}}
                    <div class="grid grid-cols-2 gap-2.5 pt-1">
                        <button type="button" wire:click="recordEvent('{{ $activeSide }}', 'goal')" @disabled($activeEventDisabled)
                                class="adm-touch-event-btn bg-[var(--blue)] text-white shadow-xs">
                            <i data-lucide="circle-dot" class="w-4 h-4"></i>
                            <span>+ Gol</span>
                        </button>
                        <button type="button" wire:click="recordEvent('{{ $activeSide }}', 'penalty')" @disabled($activeEventDisabled)
                                class="adm-touch-event-btn bg-[#168b67] text-white shadow-xs">
                            <i data-lucide="target" class="w-4 h-4"></i>
                            <span>Penalti Masuk</span>
                        </button>
                        <button type="button" wire:click="recordEvent('{{ $activeSide }}', 'yellow')" @disabled($activeEventDisabled)
                                class="adm-touch-event-btn bg-[#fef6e4] text-[#9a5b08] border border-[#f4dca8]">
                            <span class="w-3 h-4 rounded-[3px] bg-[#eab308] shrink-0"></span>
                            <span>Kartu Kuning</span>
                        </button>
                        <button type="button" wire:click="recordEvent('{{ $activeSide }}', 'red')" @disabled($activeEventDisabled)
                                class="adm-touch-event-btn bg-[#fff1f2] text-[#be2c38] border border-[#fecdd3]">
                            <span class="w-3 h-4 rounded-[3px] bg-[#dc2626] shrink-0"></span>
                            <span>Kartu Merah</span>
                        </button>
                        <button type="button" wire:click="recordEvent('{{ $activeSide }}', 'foul')" @disabled($activeEventDisabled)
                                class="adm-touch-event-btn bg-white text-[#1e2e4f] border border-[#dce3ef]">
                            <i data-lucide="alert-triangle" class="w-4 h-4 text-[#64748b]"></i>
                            <span>Pelanggaran</span>
                        </button>
                        <button type="button" wire:click="recordEvent('{{ $activeSide }}', 'timeout')" @disabled($activeEventDisabled)
                                class="adm-touch-event-btn bg-white text-[#1e2e4f] border border-[#dce3ef]">
                            <i data-lucide="timer-off" class="w-4 h-4 text-[#64748b]"></i>
                            <span>Time-out</span>
                        </button>
                    </div>

                    {{-- Collapsible Substitution & Referee Note Drawer --}}
                    <div class="pt-2 border-t border-[#edf1f7]">
                        <button
                            type="button"
                            @click="showSubInputs = !showSubInputs"
                            class="w-full flex items-center justify-between gap-2 py-1.5 text-xs font-extrabold text-[#284ec7] cursor-pointer"
                        >
                            <span>Pergantian Pemain &amp; Catatan Wasit</span>
                            <i data-lucide="chevron-down" class="w-4 h-4 transition-transform" :class="showSubInputs ? 'rotate-180' : ''"></i>
                        </button>

                        <div x-show="showSubInputs" style="display: none;" class="mt-3 space-y-3">
                            <div>
                                <label class="adm-label">Pemain Masuk (Pergantian)</label>
                                <div class="flex gap-2">
                                    <select wire:model="{{ $activeSecondaryModel }}" @disabled(!$activeTeam) class="adm-select flex-1 min-w-0">
                                        @if ($activeTeam)
                                            @foreach ($activeTeam->players as $p)
                                                <option value="{{ $p->id }}">{{ $p->order_no }}. {{ $p->full_name ?: 'Belum diisi' }}</option>
                                            @endforeach
                                        @else
                                            <option value="">Menunggu tim</option>
                                        @endif
                                    </select>
                                    <x-ui.button size="sm" variant="secondary" wire:click="recordEvent('{{ $activeSide }}', 'sub')" :disabled="$activeEventDisabled" class="shrink-0">
                                        Ganti
                                    </x-ui.button>
                                </div>
                            </div>

                            <div>
                                <label class="adm-label">Catatan Wasit</label>
                                <div class="flex gap-2">
                                    <input type="text" wire:model="{{ $activeNoteModel }}" @disabled($activeEventDisabled)
                                           placeholder="Tulis catatan wasit..."
                                           class="adm-input flex-1 min-w-0">
                                    <x-ui.button size="sm" variant="navy" wire:click="recordEvent('{{ $activeSide }}', 'note')" :disabled="$activeEventDisabled" class="shrink-0">
                                        Catat
                                    </x-ui.button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <p class="text-[11px] text-[#64748b] pt-2 border-t border-[#edf1f7]">
                        <strong class="text-[#334155]">Ofisial:</strong> {{ $activeTeam ? ($activeTeam->officials->pluck('full_name')->filter()->implode(' · ') ?: 'Belum diisi') : 'Tim belum ditentukan' }}
                    </p>
                </div>
            </div>

            {{-- MOBILE TAB 2: KONTROL (Timer, Babak & Match Commissioner) --}}
            <div x-show="mobileTab === 'controls'" style="display: none;" class="space-y-3.5">
                <div class="bg-white border border-[#e4e9f2] rounded-2xl p-4 shadow-[0_1px_3px_rgba(16,29,59,0.04)]">
                    <div class="text-[10.5px] font-extrabold uppercase tracking-[0.12em] text-[#64748b] mb-3">Kontrol Timer</div>
                    <div class="grid grid-cols-2 gap-2">
                        <x-ui.button variant="success" wire:click="runAction('start')" :disabled="!$canOperate || $locked || (bool)$match->started_at" class="w-full min-h-[44px]">Mulai</x-ui.button>
                        <x-ui.button variant="secondary" wire:click="runAction('pause')" :disabled="!$canOperate || $locked || !$isLive" class="w-full min-h-[44px]">Jeda</x-ui.button>
                        <x-ui.button variant="success" wire:click="runAction('resume')" :disabled="!$canOperate || $locked || $match->status->value !== 'paused'" class="w-full min-h-[44px]">Lanjutkan</x-ui.button>
                        <x-ui.button variant="danger" wire:click="runAction('finish')" wire:confirm="Selesaikan pertandingan ini?" :disabled="!$canOperate || $locked || !$match->started_at" class="w-full min-h-[44px]">Selesai</x-ui.button>
                        <x-ui.button
                            variant="danger"
                            wire:click="runAction('reset')"
                            wire:confirm="Reset Match #{{ $match->match_number }}? Skor, penalti, timer, seluruh kejadian/kartu, dan status pengesahan akan dikembalikan ke 0:0."
                            :disabled="!$canReset || $locked || !$canBeReset"
                            class="col-span-2 w-full min-h-[44px]"
                        >
                            <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                            <span>Reset Pertandingan</span>
                        </x-ui.button>
                    </div>
                </div>

                <div class="bg-white border border-[#e4e9f2] rounded-2xl p-4 shadow-[0_1px_3px_rgba(16,29,59,0.04)]">
                    <div class="text-[10.5px] font-extrabold uppercase tracking-[0.12em] text-[#64748b] mb-3">Babak Pertandingan</div>
                    <div class="grid grid-cols-2 gap-2">
                        <x-ui.button variant="secondary" wire:click="runAction('first_half')" :disabled="!$canOperate || $locked" class="w-full min-h-[44px]">Babak 1</x-ui.button>
                        <x-ui.button variant="secondary" wire:click="runAction('half_time')" :disabled="!$canOperate || $locked" class="w-full min-h-[44px]">Istirahat</x-ui.button>
                        <x-ui.button variant="secondary" wire:click="runAction('second_half')" :disabled="!$canOperate || $locked" class="w-full min-h-[44px]">Babak 2</x-ui.button>
                        <x-ui.button variant="secondary" wire:click="runAction('extra_time')" :disabled="!$canOperate || $locked" class="w-full min-h-[44px]">Extra Time</x-ui.button>
                        <x-ui.button variant="secondary" wire:click="runAction('penalties')" :disabled="!$canOperate || $locked" class="col-span-2 w-full min-h-[44px]">Adu Penalti</x-ui.button>
                    </div>
                </div>

                <div class="bg-white border border-[#e4e9f2] rounded-2xl p-4 shadow-[0_1px_3px_rgba(16,29,59,0.04)]">
                    <div class="text-[10.5px] font-extrabold uppercase tracking-[0.12em] text-[#64748b] mb-3">Pengesahan Commissioner</div>
                    <div class="space-y-2">
                        <x-ui.button variant="light" wire:click="runAction('correct')" :disabled="!$canJudge || $locked" class="w-full min-h-[44px]">Koreksi Skor</x-ui.button>
                        <x-ui.button variant="success" wire:click="runAction('approve')" wire:confirm="Sahkan hasil ini sebagai hasil resmi dan majukan pemenang ke babak berikutnya?" :disabled="!$canJudge || $locked" class="w-full min-h-[44px]">Sahkan Hasil Resmi</x-ui.button>
                        <x-ui.button variant="navy" wire:click="runAction('lock')" wire:confirm="{{ $locked ? 'Buka kunci laporan pertandingan?' : 'Kunci laporan sehingga tidak dapat diubah lagi?' }}" :disabled="!$canJudge" class="w-full min-h-[44px]">
                            {{ $locked ? 'Buka Kunci Laporan' : 'Kunci Laporan' }}
                        </x-ui.button>
                    </div>
                </div>
            </div>

            {{-- MOBILE TAB 3: LINIMASA --}}
            <div x-show="mobileTab === 'timeline'" style="display: none;">
                <x-ui.card title="Linimasa Kejadian" subtitle="Urutan kejadian terbaru pada laga ini." icon="clock" divided>
                    @forelse ($match->events->reverse() as $ev)
                        <div class="py-3 border-b border-[#edf1f7] last:border-0 flex items-start justify-between gap-2.5 text-xs">
                            <div class="min-w-0">
                                <div class="font-extrabold text-[#101d3b]">{{ $ev->event_type->label() }}</div>
                                <div class="mt-0.5 text-[11.5px]">
                                    <span class="font-bold {{ $ev->side === 'home' ? 'text-[#284ec7]' : 'text-[#be3b47]' }}">{{ $ev->side === 'home' ? $match->teamDisplayName('home') : $match->teamDisplayName('away') }}</span>
                                    <span class="text-[#94a3b8]"> · </span>
                                    <span class="font-medium text-[#334155]">{{ $ev->player_name ?: '—' }}</span>
                                    @if ($ev->secondary_player_name)
                                        <span class="text-[#64748b]"> → {{ $ev->secondary_player_name }}</span>
                                    @endif
                                </div>
                                @if ($ev->extra_note)
                                    <div class="text-[11px] text-[#9a5b08] font-semibold mt-1">{{ $ev->extra_note }}</div>
                                @endif
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="rounded-lg bg-[#f1f5fb] px-2 py-1 font-extrabold tabular-nums text-[#334155]">{{ $ev->minute }}′</span>
                                @if ($canOperate && ! $locked && ! $match->is_approved)
                                    <button type="button"
                                            wire:click="undoEvent({{ $ev->id }})"
                                            wire:confirm="Batalkan kejadian ini? Jika berupa gol/penalti, skor akan otomatis dikurangi."
                                            class="rounded-lg border border-[#fecdd3] bg-[#fff1f2] px-2.5 py-1 text-[11px] font-bold text-[#be2c38] active:scale-95 cursor-pointer">
                                        Batal
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#64748b] py-4 text-center">Belum ada kejadian tercatat pada pertandingan ini.</p>
                    @endforelse
                </x-ui.card>
            </div>

            {{-- MOBILE TAB 4: DSP --}}
            <div x-show="mobileTab === 'dsp'" style="display: none;">
                <x-ui.card title="DSP Pertandingan"
                           icon="clipboard-list"
                           :subtitle="$match->started_at ? 'DSP terkunci otomatis sejak kick-off.' : 'DSP dapat disunting sebelum pertandingan dimulai.'"
                           divided>
                    <textarea wire:model="dspNote" rows="5"
                              @disabled((bool)$match->started_at || !auth()->user()->can('editDsp', $match))
                              placeholder="Susunan pemain inti, nomor punggung, atau catatan verifikasi DSP..."
                              class="adm-textarea"></textarea>
                    <div class="mt-3.5 space-y-2">
                        <x-ui.button variant="navy" wire:click="saveDsp"
                                     :disabled="(bool)$match->started_at || !auth()->user()->can('editDsp', $match)"
                                     class="w-full min-h-[44px]">
                            <i data-lucide="save" class="w-4 h-4"></i>
                            <span>Simpan DSP</span>
                        </x-ui.button>
                        <a href="{{ route('admin.report', ['match' => $match->match_number]) }}"
                           class="w-full inline-flex items-center justify-center gap-2 rounded-xl border border-[#d6e2ff] bg-[#edf2ff] text-[#284ec7] py-2.5 text-xs font-extrabold">
                            <i data-lucide="file-text" class="w-4 h-4"></i>
                            <span>Buka Laporan Cetak A4</span>
                        </a>
                    </div>
                </x-ui.card>
            </div>
        </div>

        {{-- =====================================================================
             DESKTOP COMMAND CENTER CONSOLE (lg+)
             ===================================================================== --}}
        <div class="hidden lg:block space-y-5">
            {{-- Grouped Match Control Dock --}}
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-3.5">
                <div class="bg-white border border-[#e4e9f2] rounded-2xl p-4 shadow-[0_1px_3px_rgba(16,29,59,0.04)]">
                    <div class="text-[10.5px] font-extrabold uppercase tracking-[0.12em] text-[#64748b] mb-2.5">Kontrol Timer</div>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button size="sm" variant="success" wire:click="runAction('start')" :disabled="!$canOperate || $locked || (bool)$match->started_at">Mulai</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" wire:click="runAction('pause')" :disabled="!$canOperate || $locked || !$isLive">Jeda</x-ui.button>
                        <x-ui.button size="sm" variant="success" wire:click="runAction('resume')" :disabled="!$canOperate || $locked || $match->status->value !== 'paused'">Lanjutkan</x-ui.button>
                        <x-ui.button size="sm" variant="danger" wire:click="runAction('finish')" wire:confirm="Selesaikan pertandingan ini?" :disabled="!$canOperate || $locked || !$match->started_at">Selesai</x-ui.button>
                        <x-ui.button
                            size="sm"
                            variant="danger"
                            wire:click="runAction('reset')"
                            wire:confirm="Reset Match #{{ $match->match_number }}? Skor, penalti, timer, seluruh kejadian/kartu, dan status pengesahan akan dikembalikan ke 0:0."
                            :disabled="!$canReset || $locked || !$canBeReset"
                            title="{{ $locked ? 'Buka kunci laporan terlebih dahulu' : ($canBeReset ? 'Reset pertandingan ke kondisi awal' : 'Pertandingan masih dalam kondisi awal') }}"
                        >
                            <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                            <span>Reset</span>
                        </x-ui.button>
                    </div>
                </div>

                <div class="bg-white border border-[#e4e9f2] rounded-2xl p-4 shadow-[0_1px_3px_rgba(16,29,59,0.04)]">
                    <div class="text-[10.5px] font-extrabold uppercase tracking-[0.12em] text-[#64748b] mb-2.5">Babak Pertandingan</div>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button size="sm" variant="secondary" wire:click="runAction('first_half')" :disabled="!$canOperate || $locked">Babak 1</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" wire:click="runAction('half_time')" :disabled="!$canOperate || $locked">Istirahat</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" wire:click="runAction('second_half')" :disabled="!$canOperate || $locked">Babak 2</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" wire:click="runAction('extra_time')" :disabled="!$canOperate || $locked">Extra Time</x-ui.button>
                        <x-ui.button size="sm" variant="secondary" wire:click="runAction('penalties')" :disabled="!$canOperate || $locked">Adu Penalti</x-ui.button>
                    </div>
                </div>

                <div class="bg-white border border-[#e4e9f2] rounded-2xl p-4 shadow-[0_1px_3px_rgba(16,29,59,0.04)]">
                    <div class="text-[10.5px] font-extrabold uppercase tracking-[0.12em] text-[#64748b] mb-2.5">Pengesahan Commissioner</div>
                    <div class="flex flex-wrap gap-2">
                        <x-ui.button size="sm" variant="light" wire:click="runAction('correct')" :disabled="!$canJudge || $locked">Koreksi Skor</x-ui.button>
                        <x-ui.button size="sm" variant="success" wire:click="runAction('approve')" wire:confirm="Sahkan hasil ini sebagai hasil resmi dan majukan pemenang ke babak berikutnya?" :disabled="!$canJudge || $locked">Sahkan Hasil</x-ui.button>
                        <x-ui.button size="sm" variant="navy" wire:click="runAction('lock')" wire:confirm="{{ $locked ? 'Buka kunci laporan pertandingan?' : 'Kunci laporan sehingga tidak dapat diubah lagi?' }}" :disabled="!$canJudge">
                            {{ $locked ? 'Buka Kunci' : 'Kunci Laporan' }}
                        </x-ui.button>
                    </div>
                </div>
            </div>

            {{-- Home & Away Event Panels --}}
            <div class="grid grid-cols-2 gap-5">
                @foreach (['home' => $match->homeTeam, 'away' => $match->awayTeam] as $side => $team)
                    @php
                        $isFocus = $operatorSide === $side;
                        $playerModel = $side === 'home' ? 'homePlayerId' : 'awayPlayerId';
                        $secondaryModel = $side === 'home' ? 'homeSecondaryPlayerId' : 'awaySecondaryPlayerId';
                        $noteModel = $side === 'home' ? 'refereeNoteHome' : 'refereeNoteAway';
                        $eventDisabled = !$canOperate || !$team || $locked || !$match->started_at || $match->is_approved || $match->status->value === 'finished';
                    @endphp
                    <x-ui.card class="{{ $isFocus ? 'ring-2 ring-[var(--blue)]/35 border-[var(--blue)]/40' : '' }}">
                        <div class="flex items-center justify-between gap-2 pb-4 mb-4 border-b border-[#edf1f7]">
                            <div>
                                <span class="text-[10.5px] font-extrabold tracking-[0.14em] uppercase {{ $side === 'home' ? 'text-[#284ec7]' : 'text-[#be3b47]' }}">
                                    {{ strtoupper($side) }} {{ $isFocus ? '· FOKUS AKTIF' : '' }}
                                </span>
                                <h2 class="text-base font-extrabold text-[#101d3b] mt-0.5">{{ $team?->name ?? 'Menunggu tim' }}</h2>
                            </div>
                            <x-ui.badge variant="navy">{{ $side === 'home' ? $match->home_score : $match->away_score }} gol</x-ui.badge>
                        </div>

                        <div class="space-y-3.5">
                            <div>
                                <label class="adm-label">Pemain · Nama Lengkap</label>
                                <select wire:model="{{ $playerModel }}" @disabled(!$team) class="adm-select font-semibold">
                                    @if ($team)
                                        @foreach ($team->players as $p)
                                            @php $susp = $suspensions[$p->id] ?? null; @endphp
                                            <option value="{{ $p->id }}">
                                                {{ $p->order_no }}. {{ $p->full_name ?: 'Belum diisi' }} · {{ $p->is_starter ? 'Utama' : 'Cadangan' }}
                                                @if ($susp)
                                                    [KK:{{ $susp['yellow_cards'] }} KM:{{ $susp['red_cards'] }}{{ $susp['is_suspended'] ? ' · SANKSI' : '' }}]
                                                @endif
                                            </option>
                                        @endforeach
                                    @else
                                        <option value="">Menunggu tim</option>
                                    @endif
                                </select>
                            </div>

                            <div>
                                <label class="adm-label">Pemain Masuk (Pergantian)</label>
                                <select wire:model="{{ $secondaryModel }}" @disabled(!$team) class="adm-select">
                                    @if ($team)
                                        @foreach ($team->players as $p)
                                            <option value="{{ $p->id }}">{{ $p->order_no }}. {{ $p->full_name ?: 'Belum diisi' }}</option>
                                        @endforeach
                                    @else
                                        <option value="">Menunggu tim</option>
                                    @endif
                                </select>
                            </div>

                            <div>
                                <label class="adm-label">Catatan Wasit (Opsional)</label>
                                <input type="text" wire:model="{{ $noteModel }}" @disabled($eventDisabled)
                                       placeholder="Isi catatan lalu klik tombol Catatan Wasit..."
                                       class="adm-input text-xs">
                            </div>

                            <div class="grid grid-cols-2 xl:grid-cols-4 gap-2 pt-1">
                                @foreach ([
                                    ['Gol', 'goal', 'primary'],
                                    ['Kartu Kuning', 'yellow', 'secondary'],
                                    ['Kartu Merah', 'red', 'danger'],
                                    ['Pergantian', 'sub', 'secondary'],
                                    ['Pelanggaran', 'foul', 'light'],
                                    ['Time-out', 'timeout', 'light'],
                                    ['Penalti Masuk', 'penalty', 'success'],
                                    ['Catatan Wasit', 'note', 'light'],
                                ] as [$label, $evKey, $btnVariant])
                                    <x-ui.button size="sm" :variant="$btnVariant" wire:click="recordEvent('{{ $side }}', '{{ $evKey }}')" :disabled="$eventDisabled">
                                        {{ $label }}
                                    </x-ui.button>
                                @endforeach
                            </div>

                            <p class="text-[11px] text-[#64748b] pt-2 border-t border-[#edf1f7]">
                                <strong class="text-[#334155]">Ofisial:</strong> {{ $team ? ($team->officials->pluck('full_name')->filter()->implode(' · ') ?: 'Belum diisi') : 'Tim belum ditentukan' }}
                            </p>
                        </div>
                    </x-ui.card>
                @endforeach
            </div>

            {{-- Timeline & DSP --}}
            <div class="grid grid-cols-1 xl:grid-cols-[1.6fr_1fr] gap-5">
                <x-ui.card title="Linimasa Kejadian" subtitle="Urutan kejadian terbaru pada pertandingan ini." icon="clock" divided>
                    @forelse ($match->events->reverse() as $ev)
                        <div class="py-3 border-b border-[#edf1f7] last:border-0 flex items-start justify-between gap-3 text-xs">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-extrabold text-[#101d3b]">{{ $ev->event_type->label() }}</span>
                                    <span class="text-[#94a3b8]">•</span>
                                    <span class="font-bold {{ $ev->side === 'home' ? 'text-[#284ec7]' : 'text-[#be3b47]' }}">{{ $ev->side === 'home' ? $match->teamDisplayName('home') : $match->teamDisplayName('away') }}</span>
                                    <span class="text-[#94a3b8]">•</span>
                                    <span class="font-medium text-[#334155]">{{ $ev->player_name ?: '—' }}</span>
                                    @if ($ev->secondary_player_name)
                                        <span class="text-[#64748b]">→ {{ $ev->secondary_player_name }}</span>
                                    @endif
                                </div>
                                @if ($ev->extra_note)
                                    <div class="text-[11px] text-[#9a5b08] font-semibold mt-1">{{ $ev->extra_note }}</div>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <span class="rounded-md bg-[#f1f5fb] px-2 py-0.5 font-extrabold tabular-nums text-[#334155]">{{ $ev->minute }}′</span>
                                @if ($canOperate && ! $locked && ! $match->is_approved)
                                    <button type="button"
                                            wire:click="undoEvent({{ $ev->id }})"
                                            wire:confirm="Batalkan kejadian ini? Jika berupa gol/penalti, skor akan otomatis dikurangi."
                                            title="Batalkan kejadian"
                                            class="rounded-md border border-[#fecdd3] bg-[#fff1f2] px-2 py-0.5 text-[10.5px] font-bold text-[#be2c38] hover:bg-[#ffe4e6] cursor-pointer">
                                        Batal
                                    </button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[#64748b] py-3 text-center">Belum ada kejadian tercatat pada pertandingan ini.</p>
                    @endforelse
                </x-ui.card>

                <x-ui.card title="DSP Pertandingan"
                           icon="clipboard-list"
                           :subtitle="$match->started_at ? 'DSP terkunci otomatis sejak kick-off.' : 'DSP dapat disunting sebelum pertandingan dimulai.'"
                           divided>
                    <textarea wire:model="dspNote" rows="5"
                              @disabled((bool)$match->started_at || !auth()->user()->can('editDsp', $match))
                              placeholder="Susunan pemain inti, nomor punggung, atau catatan verifikasi DSP..."
                              class="adm-textarea"></textarea>
                    <div class="mt-3.5 flex items-center justify-between gap-2">
                        <x-ui.button variant="secondary" wire:click="saveDsp"
                                     :disabled="(bool)$match->started_at || !auth()->user()->can('editDsp', $match)">
                            <i data-lucide="save" class="w-3.5 h-3.5"></i>
                            <span>Simpan DSP</span>
                        </x-ui.button>
                        <a href="{{ route('admin.report', ['match' => $match->match_number]) }}" class="text-xs font-extrabold text-[var(--blue)] hover:underline">
                            Buka Laporan Cetak →
                        </a>
                    </div>
                </x-ui.card>
            </div>
        </div>
    @endif

    {{-- Inline Score Correction Modal (Native Bottom Sheet on Mobile) --}}
    @if ($showCorrectionModal)
        <div class="fixed inset-0 z-50 bg-[#091226]/70 backdrop-blur-[2px] flex items-end sm:items-center justify-center p-0 sm:p-4">
            <div class="adm-sheet-panel sm:pb-6 bg-white rounded-t-[26px] sm:rounded-2xl border-t sm:border border-[#dce3ef] p-5 sm:p-6 w-full max-w-sm shadow-2xl">
                <div class="sm:hidden pb-3"><div class="adm-sheet-handle"></div></div>
                <h3 class="text-base font-extrabold text-[#101d3b] mb-1">Koreksi Skor Pertandingan</h3>
                <p class="text-xs text-[#64748b] mb-4 leading-relaxed">Koreksi skor akan membatalkan pengesahan sementara sampai disahkan ulang oleh Match Commissioner.</p>
                <div class="grid grid-cols-2 gap-3 mb-5">
                    <div>
                        <label class="adm-label">Skor Home</label>
                        <input type="number" min="0" wire:model="correctHome" class="adm-input font-extrabold tabular-nums text-center text-lg">
                    </div>
                    <div>
                        <label class="adm-label">Skor Away</label>
                        <input type="number" min="0" wire:model="correctAway" class="adm-input font-extrabold tabular-nums text-center text-lg">
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2">
                    <x-ui.button variant="light" wire:click="$set('showCorrectionModal', false)">Batal</x-ui.button>
                    <x-ui.button variant="navy" wire:click="submitCorrection">Simpan Koreksi</x-ui.button>
                </div>
            </div>
        </div>
    @endif
</div>
