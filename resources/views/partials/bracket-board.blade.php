@props(['board', 'isAdmin' => false])

@php
    $canvas = $board['canvas'] ?? ['width' => 2680, 'height' => 1090];
    $wires = $board['wires'] ?? [];
    $edges = $board['edges'] ?? [];
    $matchesMeta = $board['matchesMeta'] ?? [];
    $labels = $board['labels'] ?? [];
    $cards = $board['cards'] ?? [];
    $podium = $board['podium'] ?? [];

    $bracketConfig = [
        'canvas' => $canvas,
        'edges' => $edges,
        'matches' => $matchesMeta,
        'isAdmin' => (bool) $isAdmin,
    ];
@endphp

<div
    x-data="bosfestBracket({{ \Illuminate\Support\Js::from($bracketConfig) }})"
    class="bracket-shell space-y-4"
    :class="{ 'is-fullscreen': isFullscreen }"
>
    {{-- Interactive Command Toolbar --}}
    <div
        class="rounded-2xl border p-3.5 sm:p-4 shadow-sm transition-colors"
        :class="isFullscreen ? 'bg-[#0e1b38] border-white/15 text-white' : 'bg-white border-[#e4e9f2] text-[#192744]'"
    >
        <div class="flex flex-wrap items-center justify-between gap-3">
            {{-- Team & Match Quick Search --}}
            <div class="relative flex-1 min-w-[230px] max-w-sm" @click.outside="searchOpen = false">
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-[#71809a] pointer-events-none"></i>
                    <input
                        type="text"
                        x-model="searchQuery"
                        @focus="searchOpen = true"
                        @input="searchOpen = true"
                        placeholder="Cari sekolah atau #match (mis. GARUT, 109)..."
                        class="w-full rounded-xl pl-9 pr-8 py-2 text-xs font-semibold border outline-none transition"
                        :class="isFullscreen
                            ? 'bg-white/10 border-white/15 text-white placeholder:text-blue-200/60 focus:border-blue-400'
                            : 'bg-[#f8faff] border-[#dce4f2] text-[#192744] placeholder:text-[#7f90ad] focus:bg-white focus:border-[var(--blue)]'"
                    >
                    <button
                        type="button"
                        x-show="searchQuery.length > 0 || lockedMatch"
                        @click="clearFocus()"
                        title="Reset pencarian & sorotan"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-[#71809a] hover:text-red-500 cursor-pointer"
                    >
                        <i data-lucide="x" class="w-3.5 h-3.5"></i>
                    </button>
                </div>

                {{-- Instant Search Dropdown --}}
                <div
                    x-show="searchOpen && searchQuery.trim().length > 0"
                    x-transition
                    style="display:none;"
                    class="absolute left-0 right-0 mt-1.5 z-40 rounded-xl bg-white border border-[#dce4f2] shadow-[0_16px_40px_rgba(16,29,59,0.2)] overflow-hidden text-[#192744]"
                >
                    <template x-if="searchResults.length === 0">
                        <div class="px-3.5 py-3 text-xs text-[#71809a]">Tidak ada tim atau laga yang cocok.</div>
                    </template>
                    <template x-for="item in searchResults" :key="item.number">
                        <button
                            type="button"
                            @click="focusMatch(item.number, false)"
                            class="w-full px-3.5 py-2.5 text-left hover:bg-[#f2f6ff] border-b border-[#edf1f8] last:border-0 flex items-center justify-between gap-2 transition cursor-pointer"
                        >
                            <div class="min-w-0">
                                <div class="text-[11px] font-extrabold text-[var(--blue)]" x-text="'Match #' + item.number + ' · ' + item.phase_label"></div>
                                <div class="text-xs font-bold text-[#101d3b] truncate" x-text="item.home_name + ' vs ' + item.away_name"></div>
                            </div>
                            <span class="shrink-0 text-[10px] font-extrabold px-2 py-0.5 rounded-md bg-[#eef2ff] text-[var(--blue)]">Lacak</span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- View Mode + Camera Presets --}}
            <div class="flex flex-wrap items-center gap-2">
                <div
                    class="inline-flex rounded-xl p-1 text-[11px] font-extrabold border"
                    :class="isFullscreen ? 'bg-white/10 border-white/15' : 'bg-[#f4f7fc] border-[#e4e9f2]'"
                >
                    <button
                        type="button"
                        @click="viewMode = 'canvas'; $nextTick(() => fitToScreen(false))"
                        :class="viewMode === 'canvas' ? 'bg-[#101d3b] text-white shadow-sm' : (isFullscreen ? 'text-blue-200 hover:text-white' : 'text-[#5b6b86] hover:text-[#101d3b]')"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg transition cursor-pointer"
                    >
                        <i data-lucide="git-branch" class="w-3.5 h-3.5"></i>
                        <span>Bagan</span>
                    </button>
                    <button
                        type="button"
                        @click="viewMode = 'rounds'"
                        :class="viewMode === 'rounds' ? 'bg-[#101d3b] text-white shadow-sm' : (isFullscreen ? 'text-blue-200 hover:text-white' : 'text-[#5b6b86] hover:text-[#101d3b]')"
                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg transition cursor-pointer"
                    >
                        <i data-lucide="list" class="w-3.5 h-3.5"></i>
                        <span>Per Babak</span>
                    </button>
                </div>

                {{-- Camera Focus Buttons (Canvas Mode Only) --}}
                <div x-show="viewMode === 'canvas'" class="hidden xl:inline-flex items-center gap-1 text-[11px] font-bold">
                    <button type="button" @click="focusRegion('all')" class="px-2.5 py-1.5 rounded-lg border transition cursor-pointer" :class="isFullscreen ? 'border-white/15 bg-white/10 hover:bg-white/20 text-white' : 'border-[#e4e9f2] bg-[#f8faff] hover:bg-[#eef2ff] text-[#334155]'">Muat Semua</button>
                    <button type="button" @click="focusRegion('left')" class="px-2.5 py-1.5 rounded-lg border transition cursor-pointer" :class="isFullscreen ? 'border-white/15 bg-white/10 hover:bg-white/20 text-white' : 'border-[#e4e9f2] bg-[#f8faff] hover:bg-[#eef2ff] text-[#334155]'">Sisi Kiri</button>
                    <button type="button" @click="focusRegion('center')" class="px-2.5 py-1.5 rounded-lg border transition cursor-pointer" :class="isFullscreen ? 'border-amber-400/35 bg-amber-400/15 hover:bg-amber-400/25 text-amber-200' : 'border-amber-200 bg-amber-50 hover:bg-amber-100 text-amber-800'">Final</button>
                    <button type="button" @click="focusRegion('right')" class="px-2.5 py-1.5 rounded-lg border transition cursor-pointer" :class="isFullscreen ? 'border-white/15 bg-white/10 hover:bg-white/20 text-white' : 'border-[#e4e9f2] bg-[#f8faff] hover:bg-[#eef2ff] text-[#334155]'">Sisi Kanan</button>
                </div>
            </div>

            {{-- Zoom, Theme & Fullscreen Controls --}}
            <div x-show="viewMode === 'canvas'" class="flex items-center gap-1.5">
                <button
                    type="button"
                    @click="zoomBy(-0.12)"
                    title="Perkecil"
                    class="w-8 h-8 rounded-lg border grid place-items-center font-extrabold text-sm transition cursor-pointer"
                    :class="isFullscreen ? 'border-white/15 bg-white/10 hover:bg-white/20 text-white' : 'border-[#e4e9f2] bg-white hover:bg-[#f4f7fc] text-[#192744]'"
                >−</button>

                <span
                    class="w-11 text-center text-xs font-extrabold tabular-nums"
                    x-text="Math.round(scale * 100) + '%'"
                >60%</span>

                <button
                    type="button"
                    @click="zoomBy(0.12)"
                    title="Perbesar"
                    class="w-8 h-8 rounded-lg border grid place-items-center font-extrabold text-sm transition cursor-pointer"
                    :class="isFullscreen ? 'border-white/15 bg-white/10 hover:bg-white/20 text-white' : 'border-[#e4e9f2] bg-white hover:bg-[#f4f7fc] text-[#192744]'"
                >+</button>

                <button
                    type="button"
                    @click="fitToScreen(true)"
                    title="Muat seluruh bagan ke layar"
                    class="h-8 px-2.5 rounded-lg border text-xs font-bold inline-flex items-center gap-1 transition cursor-pointer"
                    :class="isFullscreen ? 'border-white/15 bg-white/10 hover:bg-white/20 text-white' : 'border-[#e4e9f2] bg-white hover:bg-[#f4f7fc] text-[#192744]'"
                >
                    <i data-lucide="scan" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Fit</span>
                </button>

                <button
                    type="button"
                    @click="toggleTheme()"
                    :title="theme === 'dark' ? 'Ganti ke mode terang' : 'Ganti ke mode stadion gelap'"
                    class="w-8 h-8 rounded-lg border grid place-items-center transition cursor-pointer"
                    :class="isFullscreen ? 'border-white/15 bg-white/10 hover:bg-white/20 text-white' : 'border-[#e4e9f2] bg-white hover:bg-[#f4f7fc] text-[#192744]'"
                >
                    <i data-lucide="sun" x-show="theme === 'dark'" class="w-4 h-4"></i>
                    <i data-lucide="moon" x-show="theme === 'light'" style="display:none;" class="w-4 h-4"></i>
                </button>

                <button
                    type="button"
                    @click="toggleFullscreen()"
                    :title="isFullscreen ? 'Keluar layar penuh (Esc)' : 'Tampilan layar penuh'"
                    class="w-8 h-8 rounded-lg border grid place-items-center transition cursor-pointer"
                    :class="isFullscreen ? 'border-blue-400/40 bg-[var(--blue)] text-white' : 'border-[#e4e9f2] bg-white hover:bg-[#f4f7fc] text-[#192744]'"
                >
                    <i data-lucide="maximize-2" x-show="!isFullscreen" class="w-4 h-4"></i>
                    <i data-lucide="minimize-2" x-show="isFullscreen" style="display:none;" class="w-4 h-4"></i>
                </button>
            </div>
        </div>

        {{-- Active Traced Path Indicator Bar --}}
        <div
            x-show="lockedMatch"
            x-transition
            style="display:none;"
            class="mt-3 pt-3 border-t flex flex-wrap items-center justify-between gap-2 text-xs"
            :class="isFullscreen ? 'border-white/10 text-blue-100' : 'border-[#edf1f8] text-[#192744]'"
        >
            <div class="flex items-center gap-2 font-bold">
                <span class="w-2 h-2 rounded-full bg-[var(--blue)]"></span>
                <span>Menyorot jalur knockout <strong x-text="'Match #' + lockedMatch"></strong> menuju Grand Final</span>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="selectedMatch = lockedMatch"
                    class="px-2.5 py-1 rounded-lg bg-[var(--blue)] text-white text-[11px] font-extrabold hover:opacity-95 cursor-pointer"
                >
                    Detail Laga
                </button>
                <button
                    type="button"
                    @click="clearFocus()"
                    class="px-2.5 py-1 rounded-lg border text-[11px] font-bold cursor-pointer"
                    :class="isFullscreen ? 'border-white/20 hover:bg-white/10 text-white' : 'border-[#dce4f2] hover:bg-[#f4f7fc] text-[#475569]'"
                >
                    Reset Sorotan
                </button>
            </div>
        </div>
    </div>

    {{-- MODE 1: Interactive Pan & Zoom Canvas Arena --}}
    <div
        x-show="viewMode === 'canvas'"
        x-ref="stage"
        :data-theme="theme"
        :class="{ 'is-panning': isPanning }"
        @pointerdown="startPan($event)"
        @pointermove="onPan($event)"
        @pointerup="endPan($event)"
        @pointercancel="endPan($event)"
        @wheel="onWheel($event)"
        class="bracket-stage"
        tabindex="0"
        aria-label="Bagan interaktif 36 posisi"
    >
        <div
            class="bracket-canvas"
            :class="{ 'is-animating': isAnimating, 'has-focus': hasFocus }"
            :style="`width: ${canvasW}px; height: ${canvasH}px; transform: ${canvasTransform};`"
        >
            {{-- Smooth Cubic Bezier Wires (Base Layer + Active Animated Flow Layer) --}}
            <svg class="bk-wires" width="{{ $canvas['width'] }}" height="{{ $canvas['height'] }}" aria-hidden="true">
                @foreach ($wires as $wire)
                    <path
                        d="{{ $wire['d'] }}"
                        class="bk-wire {{ $wire['is_third'] ? 'is-third' : '' }} {{ ($wire['is_completed'] ?? false) ? 'is-completed' : '' }}"
                        :class="{ 'is-active': isWireActive({{ $wire['from'] }}, {{ $wire['to'] }}) }"
                    />
                    <path
                        x-show="isWireActive({{ $wire['from'] }}, {{ $wire['to'] }})"
                        style="display:none;"
                        d="{{ $wire['d'] }}"
                        class="bk-wire is-active-flow"
                    />
                @endforeach
            </svg>

            {{-- Round Column Labels --}}
            @foreach ($labels as $lbl)
                <div class="bk-round-label" style="left: {{ $lbl['x'] }}px; width: {{ $lbl['w'] ?? 200 }}px;">
                    {{ $lbl['text'] }}
                </div>
            @endforeach

            {{-- Center Championship Emblem --}}
            <div class="bk-center-emblem">
                <div class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[10px] font-extrabold tracking-[0.14em] uppercase"
                    :class="theme === 'dark' ? 'bg-amber-400/15 text-amber-300 border border-amber-400/30' : 'bg-amber-50 text-amber-700 border border-amber-200'">
                    <i data-lucide="trophy" class="w-3.5 h-3.5"></i>
                    <span>FASE KNOCKOUT · 36 POSISI</span>
                </div>
            </div>

            {{-- Interactive Match Cards --}}
            @foreach ($cards as $matchNumber => $card)
                @php
                    /** @var \App\Models\GameMatch $m */
                    $m = $card['match'];
                    $cardTypeClass = $matchNumber <= 112
                        ? 'is-prelim'
                        : ($matchNumber === 144 ? 'is-final' : ($matchNumber === 143 ? 'is-third' : ''));
                    $liveClass = ($card['is_live'] ?? false) ? 'is-live' : '';
                    $winSide = $card['winning_side'] ?? null;
                    $schedText = $card['show_schedule'] && $m->scheduled_date
                        ? $m->scheduled_date->format('d/m').($m->start_time ? ' '.$m->start_time : '')
                        : 'Menyusul';
                @endphp

                <div
                    role="button"
                    tabindex="0"
                    @mouseenter="hoveredMatch = {{ $matchNumber }}"
                    @mouseleave="hoveredMatch = null"
                    @click.stop="openMatch({{ $matchNumber }})"
                    @keydown.enter.prevent="openMatch({{ $matchNumber }})"
                    :class="{
                        'is-path': isCardInPath({{ $matchNumber }}),
                        'is-selected': activeMatchNumber === {{ $matchNumber }}
                    }"
                    class="bk-card {{ $cardTypeClass }} {{ $liveClass }}"
                    style="left: {{ $card['x'] }}px; top: {{ $card['y'] }}px; width: {{ $card['w'] ?? 200 }}px;"
                    title="Klik untuk detail · Match #{{ $m->match_number }} ({{ $m->teamDisplayName('home') }} vs {{ $m->teamDisplayName('away') }})"
                >
                    <div class="bk-meta">
                        <span class="bk-match-no">
                            #{{ $m->match_number }}{{ $matchNumber === 144 ? ' · FINAL' : ($matchNumber === 143 ? ' · JUARA 3' : '') }}
                        </span>
                        <div class="bk-meta-right">
                            @if ($card['is_live'] ?? false)
                                <span class="bk-live-tag">● LIVE</span>
                            @elseif ($card['is_bye'])
                                <span class="bk-bye-tag">BYE</span>
                            @endif
                            <span class="bk-sched">{{ $schedText }}</span>
                        </div>
                    </div>

                    <div class="bk-rows">
                        {{-- Home Row --}}
                        <div class="bk-row is-home {{ $m->home_team_id ? '' : 'is-pending' }} {{ $winSide === 'home' ? 'is-winner' : ($winSide === 'away' ? 'is-loser' : '') }}">
                            <span class="bk-slot">{{ $m->home_source_type === 'slot' ? $m->home_source_ref : '' }}</span>
                            <span class="bk-name">{{ $m->teamDisplayName('home') }}</span>
                            <span class="bk-score">{{ $card['show_score'] ? $m->home_score : '–' }}</span>
                        </div>

                        {{-- Away Row --}}
                        <div class="bk-row is-away {{ $m->away_team_id ? '' : 'is-pending' }} {{ $winSide === 'away' ? 'is-winner' : ($winSide === 'home' ? 'is-loser' : '') }}">
                            <span class="bk-slot">{{ $m->away_source_type === 'slot' ? $m->away_source_ref : '' }}</span>
                            <span class="bk-name">{{ $m->teamDisplayName('away') }}</span>
                            <span class="bk-score">{{ $card['show_score'] ? $m->away_score : '–' }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Floating Bottom Legend & Gesture Hints --}}
        <div class="pointer-events-none absolute bottom-3 left-3 right-3 flex flex-wrap items-center justify-between gap-2 z-20">
            <div
                class="pointer-events-auto inline-flex flex-wrap items-center gap-3 rounded-xl px-3 py-1.5 text-[11px] font-bold backdrop-blur-md border"
                :class="theme === 'dark' ? 'bg-[#0b152c]/82 border-white/12 text-blue-100' : 'bg-white/90 border-[#dce4f2] text-[#334155]'"
            >
                <span class="inline-flex items-center gap-1.5"><i class="w-2.5 h-2.5 rounded-sm bg-[#3b82f6] inline-block"></i> Home</span>
                <span class="inline-flex items-center gap-1.5"><i class="w-2.5 h-2.5 rounded-sm bg-[#f97316] inline-block"></i> Away</span>
                <span class="inline-flex items-center gap-1.5"><i class="w-2.5 h-2.5 rounded-sm bg-[#168b67] inline-block"></i> Pemenang</span>
                <span class="hidden sm:inline text-[10px] opacity-75">· Garis putus-putus: Juara 3</span>
            </div>

            <div
                class="hidden md:inline-flex items-center gap-2 rounded-xl px-3 py-1.5 text-[11px] font-semibold backdrop-blur-md border"
                :class="theme === 'dark' ? 'bg-[#0b152c]/82 border-white/12 text-blue-200/85' : 'bg-white/90 border-[#dce4f2] text-[#64748b]'"
            >
                <i data-lucide="move" class="w-3.5 h-3.5"></i>
                <span>Seret untuk geser · Hover untuk lacak jalur · Klik kartu untuk detail · Ctrl+Scroll zoom</span>
            </div>
        </div>
    </div>

    {{-- MODE 2: Clean Round-by-Round Mobile-Friendly List View --}}
    <div x-show="viewMode === 'rounds'" style="display:none;" class="space-y-4">
        <div class="flex flex-wrap items-center gap-2">
            <template x-for="r in roundList" :key="r.key">
                <button
                    type="button"
                    @click="activeRound = r.key"
                    class="px-3.5 py-2 rounded-xl text-xs font-extrabold border transition cursor-pointer"
                    :class="activeRound === r.key
                        ? 'bg-[#101d3b] text-white border-[#101d3b] shadow-sm'
                        : 'bg-white text-[#475569] border-[#e4e9f2] hover:border-[var(--blue)]/50'"
                >
                    <span x-text="r.label"></span>
                    <span class="ml-1 opacity-70 text-[10px]" x-text="r.range"></span>
                </button>
            </template>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
            <template x-for="m in matchesInActiveRound" :key="m.number">
                <div
                    @click="openMatch(m.number)"
                    class="group rounded-2xl bg-white border border-[#e4e9f2] hover:border-[var(--blue)]/50 hover:shadow-[0_12px_28px_rgba(49,93,232,0.1)] p-4 transition-all duration-200 cursor-pointer"
                >
                    <div class="flex items-center justify-between text-[11px] font-bold mb-3">
                        <span class="text-[var(--blue)] font-extrabold" x-text="'Match #' + m.number + ' · ' + m.phase_label"></span>
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                            :class="m.is_live ? 'bg-red-50 text-red-600' : (m.is_approved ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600')"
                            x-text="m.status_label"
                        ></span>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 border-l-[3px] border-[#3b82f6]" :class="m.winning_side === 'home' ? 'bg-emerald-50' : 'bg-[#f8faff]'">
                            <span class="text-xs font-extrabold text-[#101d3b] truncate" x-text="m.home_name"></span>
                            <span class="text-xs font-extrabold tabular-nums px-2 py-0.5 rounded bg-white border border-[#e4e9f2]" x-text="m.show_score ? m.home_score : '–'"></span>
                        </div>
                        <div class="flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 border-l-[3px] border-[#f97316]" :class="m.winning_side === 'away' ? 'bg-emerald-50' : 'bg-[#f8faff]'">
                            <span class="text-xs font-extrabold text-[#101d3b] truncate" x-text="m.away_name"></span>
                            <span class="text-xs font-extrabold tabular-nums px-2 py-0.5 rounded bg-white border border-[#e4e9f2]" x-text="m.show_score ? m.away_score : '–'"></span>
                        </div>
                    </div>

                    <div class="mt-3 pt-2.5 border-t border-[#eef2f8] flex items-center justify-between text-[11px] text-[#71809a]">
                        <span x-text="m.date + (m.time !== '—' ? ' · ' + m.time : '')"></span>
                        <button
                            type="button"
                            @click.stop="focusMatch(m.number, false)"
                            class="font-extrabold text-[var(--blue)] hover:underline cursor-pointer"
                        >
                            Lihat di Bagan →
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Interactive Match Detail Inspector Modal --}}
    <div
        x-show="selectedMatchData"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        style="display:none;"
        class="fixed inset-0 z-[70] flex items-center justify-center p-4 bg-[#071022]/70 backdrop-blur-sm"
        @click.self="selectedMatch = null"
    >
        <template x-if="selectedMatchData">
            <div class="w-full max-w-lg rounded-2xl bg-white border border-[#dce4f2] shadow-[0_24px_64px_rgba(7,16,34,0.45)] overflow-hidden text-[#192744]">
                {{-- Modal Dark Header --}}
                <div class="bg-gradient-to-r from-[#0e1b38] to-[#172b56] text-white p-5 flex items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 text-[11px] font-extrabold uppercase tracking-wider text-blue-300">
                            <span x-text="'Match #' + selectedMatchData.number"></span>
                            <span>·</span>
                            <span x-text="selectedMatchData.phase_label"></span>
                        </div>
                        <div class="mt-1.5 inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-extrabold"
                            :class="selectedMatchData.is_live ? 'bg-red-500/25 text-red-200' : (selectedMatchData.is_approved ? 'bg-emerald-500/25 text-emerald-200' : 'bg-white/10 text-blue-100')"
                            x-text="selectedMatchData.status_label"
                        ></div>
                    </div>

                    <button
                        type="button"
                        @click="selectedMatch = null"
                        class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 grid place-items-center text-white transition cursor-pointer"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                {{-- Matchup Scoreboard --}}
                <div class="p-5 sm:p-6 space-y-5">
                    <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3">
                        <div class="text-center">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-[#eef2ff] border border-blue-200 text-[var(--blue)] font-extrabold text-sm grid place-items-center mb-2" x-text="selectedMatchData.home_initials"></div>
                            <div class="text-xs sm:text-sm font-extrabold text-[#101d3b] leading-snug" x-text="selectedMatchData.home_name"></div>
                            <div class="text-[10px] font-bold text-[#71809a] mt-0.5" x-text="selectedMatchData.home_slot ? 'Home · Posisi ' + selectedMatchData.home_slot : 'Home'"></div>
                        </div>

                        <div class="text-center">
                            <template x-if="selectedMatchData.show_score">
                                <div class="px-4 py-2.5 rounded-2xl bg-[#101d3b] text-white font-extrabold text-2xl tabular-nums shadow-md">
                                    <span x-text="selectedMatchData.home_score"></span>
                                    <span class="text-white/40 mx-1">:</span>
                                    <span x-text="selectedMatchData.away_score"></span>
                                </div>
                            </template>
                            <template x-if="!selectedMatchData.show_score">
                                <div class="px-3.5 py-2 rounded-xl bg-[#f1f5fc] border border-[#dce4f2] text-[var(--blue)] font-extrabold text-xs tracking-widest">
                                    VS
                                </div>
                            </template>
                            <div
                                x-show="selectedMatchData.pen_home > 0 || selectedMatchData.pen_away > 0"
                                class="text-[11px] font-extrabold text-amber-700 mt-1.5"
                                x-text="'Penalti: ' + selectedMatchData.pen_home + ' – ' + selectedMatchData.pen_away"
                            ></div>
                        </div>

                        <div class="text-center">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-orange-50 border border-orange-200 text-orange-600 font-extrabold text-sm grid place-items-center mb-2" x-text="selectedMatchData.away_initials"></div>
                            <div class="text-xs sm:text-sm font-extrabold text-[#101d3b] leading-snug" x-text="selectedMatchData.away_name"></div>
                            <div class="text-[10px] font-bold text-[#71809a] mt-0.5" x-text="selectedMatchData.away_slot ? 'Away · Posisi ' + selectedMatchData.away_slot : 'Away'"></div>
                        </div>
                    </div>

                    {{-- Match Info Grid --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs">
                        <div class="rounded-xl bg-[#f8faff] border border-[#e7edf8] p-3">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#71809a]">Tanggal</div>
                            <div class="font-extrabold text-[#101d3b] mt-0.5" x-text="selectedMatchData.date"></div>
                        </div>
                        <div class="rounded-xl bg-[#f8faff] border border-[#e7edf8] p-3">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#71809a]">Kickoff</div>
                            <div class="font-extrabold text-[#101d3b] mt-0.5" x-text="selectedMatchData.time"></div>
                        </div>
                        <div class="rounded-xl bg-[#f8faff] border border-[#e7edf8] p-3">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#71809a]">Arena</div>
                            <div class="font-extrabold text-[#101d3b] mt-0.5 truncate" x-text="selectedMatchData.venue"></div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-[#edf1f8]">
                        <button
                            type="button"
                            @click="focusMatch(selectedMatchData.number, false); selectedMatch = null"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-[#eef2ff] text-[var(--blue)] hover:bg-[var(--blue)] hover:text-white px-3.5 py-2 text-xs font-extrabold transition cursor-pointer"
                        >
                            <i data-lucide="git-branch" class="w-3.5 h-3.5"></i>
                            <span>Lacak Jalur ke Final</span>
                        </button>

                        <div class="flex items-center gap-2">
                            <template x-if="isAdmin">
                                <div class="flex items-center gap-2">
                                    @if ($isAdmin && auth()->user()?->canAny(['operate_live_match', 'judge_match', 'override_winner']))
                                        <form
                                            method="POST"
                                            :action="selectedMatchData.reset_url"
                                            @submit="if (!confirm('Reset Match #' + selectedMatchData.number + '? Skor, penalti, timer, seluruh kejadian, dan pengesahan akan dikembalikan ke 0:0.')) $event.preventDefault()"
                                            class="inline-flex"
                                        >
                                            @csrf
                                            <button
                                                type="submit"
                                                :disabled="selectedMatchData.is_locked || !selectedMatchData.can_reset"
                                                :title="selectedMatchData.is_locked ? 'Buka kunci laporan terlebih dahulu' : (selectedMatchData.can_reset ? 'Reset pertandingan ke kondisi awal' : 'Pertandingan masih dalam kondisi awal')"
                                                class="inline-flex items-center gap-1.5 rounded-xl border border-[#fecdd3] bg-[#fff1f2] hover:bg-[#ffe4e6] text-[#be2c38] px-3.5 py-2 text-xs font-extrabold transition disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer"
                                            >
                                                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                                                <span>Reset</span>
                                            </button>
                                        </form>
                                    @endif
                                    <a
                                        :href="selectedMatchData.admin_url"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-[var(--blue)] text-white px-4 py-2 text-xs font-extrabold hover:opacity-95 shadow-sm"
                                    >
                                        <i data-lucide="radio" class="w-3.5 h-3.5"></i>
                                        <span>Buka Live Console</span>
                                    </a>
                                </div>
                            </template>
                            <template x-if="!isAdmin">
                                <div class="flex items-center gap-2">
                                    <a
                                        :href="selectedMatchData.schedule_url"
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-[#dce4f2] bg-white hover:bg-[#f4f7fc] text-[#192744] px-3.5 py-2 text-xs font-bold transition"
                                    >
                                        Jadwal
                                    </a>
                                    <a
                                        :href="selectedMatchData.ticket_url"
                                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#101d3b] hover:bg-[#1a2e5a] text-white px-4 py-2 text-xs font-extrabold transition"
                                    >
                                        <i data-lucide="ticket" class="w-3.5 h-3.5"></i>
                                        <span>Booking Tiket</span>
                                    </a>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>

    {{-- Championship Podium Showcase (hidden during fullscreen canvas) --}}
    <div x-show="!isFullscreen" class="bg-white border border-[#e4e9f2] rounded-2xl shadow-[0_6px_26px_rgba(16,29,59,0.04)] p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <div class="inline-flex items-center gap-1.5 text-[11px] font-extrabold uppercase tracking-[0.12em] text-amber-600 mb-0.5">
                    <i data-lucide="trophy" class="w-3.5 h-3.5"></i>
                    Podium Resmi Turnamen
                </div>
                <h2 class="text-base sm:text-lg font-extrabold text-[#101d3b]">Posisi Akhir 4 Besar</h2>
            </div>
            <button
                type="button"
                @click="focusRegion('center')"
                class="text-xs font-extrabold text-[var(--blue)] hover:underline cursor-pointer"
            >
                Fokus ke Final &amp; Juara 3 →
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 text-xs">
            <div class="relative rounded-2xl border border-amber-300/80 bg-gradient-to-br from-amber-50 via-yellow-50/70 to-white p-4 shadow-sm overflow-hidden">
                <div class="flex items-center justify-between mb-2">
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider text-amber-800">
                        <i data-lucide="trophy" class="w-3.5 h-3.5 text-amber-500"></i>
                        Juara 1
                    </span>
                    <span class="w-7 h-7 rounded-lg bg-amber-400 text-[#101d3b] font-extrabold grid place-items-center text-xs shadow-sm">1</span>
                </div>
                <div class="text-sm font-extrabold text-[#101d3b] truncate">{{ $podium['first'] ?? 'Pemenang Match 144' }}</div>
                <div class="text-[10px] font-semibold text-amber-700/80 mt-1">Match #144 · Grand Final</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-50 to-white p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider text-slate-600">
                        <i data-lucide="medal" class="w-3.5 h-3.5 text-slate-400"></i>
                        Juara 2
                    </span>
                    <span class="w-7 h-7 rounded-lg bg-slate-200 text-[#101d3b] font-extrabold grid place-items-center text-xs">2</span>
                </div>
                <div class="text-sm font-extrabold text-[#101d3b] truncate">{{ $podium['second'] ?? 'Kalah Match 144' }}</div>
                <div class="text-[10px] font-semibold text-slate-500 mt-1">Runner-Up Final</div>
            </div>

            <div class="rounded-2xl border border-orange-200 bg-gradient-to-br from-orange-50/70 to-white p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="inline-flex items-center gap-1.5 text-[10px] font-extrabold uppercase tracking-wider text-orange-700">
                        <i data-lucide="award" class="w-3.5 h-3.5 text-orange-500"></i>
                        Juara 3
                    </span>
                    <span class="w-7 h-7 rounded-lg bg-orange-200 text-orange-900 font-extrabold grid place-items-center text-xs">3</span>
                </div>
                <div class="text-sm font-extrabold text-[#101d3b] truncate">{{ $podium['third'] ?? 'Pemenang Match 143' }}</div>
                <div class="text-[10px] font-semibold text-orange-700/80 mt-1">Match #143 · Perebutan Juara 3</div>
            </div>

            <div class="rounded-2xl border border-[#e4e9f2] bg-[#f8faff] p-4">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#64748b]">Peringkat 4</span>
                    <span class="w-7 h-7 rounded-lg bg-[#e8eef8] text-[#475569] font-extrabold grid place-items-center text-xs">4</span>
                </div>
                <div class="text-sm font-extrabold text-[#101d3b] truncate">{{ $podium['fourth'] ?? 'Kalah Match 143' }}</div>
                <div class="text-[10px] font-semibold text-[#71809a] mt-1">Semifinalis</div>
            </div>
        </div>
    </div>
</div>
