@props([
    'phaseProgress' => collect(),
    'podium' => [],
])

@php
    $phasesJson = $phaseProgress->values()->toArray();
    $defaultIndex = $phaseProgress->search(fn ($p) => ($p['live'] ?? 0) > 0);
    if ($defaultIndex === false) {
        $defaultIndex = $phaseProgress->search(fn ($p) => ($p['percent'] ?? 0) < 100);
    }
    if ($defaultIndex === false) {
        $defaultIndex = 0;
    }

    $hasPodium = ! empty($podium['first']) || ! empty($podium['second']) || ! empty($podium['third']);
@endphp

<section
    class="space-y-5"
    data-reveal
    x-data="{
        active: {{ (int) $defaultIndex }},
        phases: {{ \Illuminate\Support\Js::from($phasesJson) }},
        get current() { return this.phases[this.active] || this.phases[0] || {}; }
    }"
>
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="font-mono-tech text-[10px] font-bold uppercase tracking-[0.18em] text-[var(--blue)] mb-1.5">
                01 / Alur Babak Gugur
            </p>
            <h2 class="font-display font-extrabold uppercase text-3xl sm:text-4xl text-[#070e1f] tracking-tight leading-none">
                Perjalanan Knockout 36 Besar
            </h2>
        </div>

        <a
            href="{{ route('public.bracket') }}"
            class="group inline-flex items-center gap-2 rounded-full border border-[#d6dfee] bg-white hover:border-[#070e1f] hover:bg-[#070e1f] hover:text-white px-4 py-2 text-xs font-bold text-[#070e1f] transition-all duration-150"
        >
            <span>Buka Bagan Lengkap</span>
            <i data-lucide="arrow-up-right" class="w-3.5 h-3.5 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"></i>
        </a>
    </div>

    {{-- Interactive 6-Stage Architectural Timeline --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
        <template x-for="(p, idx) in phases" :key="p.key">
            <button
                type="button"
                @click="active = idx"
                class="group relative text-left rounded-2xl border p-4 transition-all duration-200 cursor-pointer overflow-hidden"
                :class="active === idx
                    ? 'bg-[#070e1f] text-white border-[#070e1f] shadow-[0_14px_30px_-14px_rgba(7,14,31,0.55)] -translate-y-0.5'
                    : 'bg-white text-[#101d3b] border-[#e0e6f0] hover:border-[#070e1f]/50'"
            >
                <div class="flex items-center justify-between gap-1 mb-2.5">
                    <span
                        class="font-mono-tech text-[10px] font-bold"
                        :class="active === idx ? 'text-[#d4f653]' : 'text-[#8494b0]'"
                        x-text="'0' + (idx + 1)"
                    ></span>
                    <span
                        x-show="p.live > 0"
                        class="inline-flex items-center gap-1 font-mono-tech text-[9px] font-bold text-red-400"
                    >
                        <span class="w-1.5 h-1.5 rounded-full bg-red-400 animate-pulse"></span>
                        LIVE
                    </span>
                    <span
                        x-show="p.live === 0 && p.percent === 100 && p.total > 0"
                        class="font-mono-tech text-[10px] font-bold text-emerald-500"
                    >DONE</span>
                    <span
                        x-show="p.live === 0 && (p.percent < 100 || p.total === 0)"
                        class="font-mono-tech text-[10px]"
                        :class="active === idx ? 'text-[#8da4ce]' : 'text-[#8494b0]'"
                        x-text="p.range"
                    ></span>
                </div>

                <div class="font-display font-bold uppercase text-lg leading-tight tracking-wide truncate" x-text="p.label"></div>

                <div class="mt-3 flex items-center justify-between gap-2">
                    <div class="h-1 flex-1 rounded-full overflow-hidden" :class="active === idx ? 'bg-white/15' : 'bg-[#e6ecf5]'">
                        <div
                            class="h-full rounded-full transition-all duration-300"
                            :class="active === idx ? 'bg-[#d4f653]' : 'bg-[var(--blue)]'"
                            :style="'width: ' + p.percent + '%'"
                        ></div>
                    </div>
                    <span
                        class="font-mono-tech text-[10px] font-bold shrink-0"
                        :class="active === idx ? 'text-white/80' : 'text-[#64748b]'"
                        x-text="p.percent + '%'"
                    ></span>
                </div>
            </button>
        </template>
    </div>

    {{-- Selected Stage Telemetry Inspector --}}
    <div class="rounded-2xl bg-[#070e1f] text-white border border-white/10 p-5 sm:p-6 flex flex-col md:flex-row md:items-center justify-between gap-5">
        <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-0.5 rounded-md bg-[#d4f653] text-[#070e1f] font-mono-tech text-[10px] font-bold" x-text="current.range"></span>
                <h3 class="font-display font-extrabold uppercase text-2xl tracking-wide text-white leading-none" x-text="current.label"></h3>
                <span class="font-mono-tech text-[11px] text-[#8da4ce]" x-text="current.done + ' / ' + current.total + ' laga disahkan'"></span>
            </div>
            <p class="text-xs sm:text-sm text-[#9db1d6]" x-text="current.desc"></p>
        </div>

        <div class="flex flex-wrap items-center gap-5 shrink-0">
            <div class="min-w-[130px]">
                <div class="flex items-center justify-between font-mono-tech text-[10px] uppercase tracking-wider text-[#8da4ce] mb-1.5">
                    <span>Progres Fase</span>
                    <span class="font-bold text-[#d4f653]" x-text="current.percent + '%'"></span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-white/12 overflow-hidden">
                    <div
                        class="h-full rounded-full bg-[#d4f653] transition-all duration-300"
                        :style="'width: ' + current.percent + '%'"
                    ></div>
                </div>
            </div>

            <a
                :href="'{{ route('public.schedule') }}?phase=' + encodeURIComponent(current.key || '')"
                class="inline-flex items-center gap-2 rounded-full bg-white hover:bg-[#d4f653] text-[#070e1f] px-5 py-2.5 text-xs font-extrabold transition-colors"
            >
                <span>Jadwal Fase Ini</span>
                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>
    </div>

    @if ($hasPodium)
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-1">
            <div class="rounded-2xl bg-white border border-[#e0e6f0] border-t-4 border-t-amber-400 p-5">
                <div class="font-mono-tech text-[10px] font-bold uppercase tracking-[0.16em] text-amber-700">Champion · Juara 1</div>
                <div class="font-display font-extrabold uppercase text-2xl text-[#070e1f] truncate mt-1">{{ $podium['first'] ?? 'Menunggu Final' }}</div>
            </div>
            <div class="rounded-2xl bg-white border border-[#e0e6f0] border-t-4 border-t-slate-400 p-5">
                <div class="font-mono-tech text-[10px] font-bold uppercase tracking-[0.16em] text-slate-600">Runner-up · Juara 2</div>
                <div class="font-display font-extrabold uppercase text-2xl text-[#070e1f] truncate mt-1">{{ $podium['second'] ?? 'Menunggu Final' }}</div>
            </div>
            <div class="rounded-2xl bg-white border border-[#e0e6f0] border-t-4 border-t-amber-700/70 p-5">
                <div class="font-mono-tech text-[10px] font-bold uppercase tracking-[0.16em] text-[#7c5636]">Third Place · Juara 3</div>
                <div class="font-display font-extrabold uppercase text-2xl text-[#070e1f] truncate mt-1">{{ $podium['third'] ?? 'Menunggu Laga #143' }}</div>
            </div>
        </div>
    @endif
</section>
