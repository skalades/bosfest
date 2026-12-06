@props([
    'upcoming' => collect(),
    'latestNews' => collect(),
])

@php
    $upcomingPhases = $upcoming
        ->map(fn ($m) => ['key' => $m->phase->value, 'label' => $m->phase->label()])
        ->unique('key')
        ->values();
@endphp

<section class="grid grid-cols-1 lg:grid-cols-[1.55fr_1fr] gap-6 items-start">
    {{-- Left: Broadcast Fixture Ledger with Instant Phase Filtering --}}
    <div
        class="bg-white border border-[#e0e6f0] rounded-3xl p-5 sm:p-7"
        data-reveal
        x-data="{ selectedPhase: 'all' }"
    >
        <div class="flex flex-wrap items-end justify-between gap-3 pb-5 border-b border-[#edf1f8] mb-5">
            <div>
                <p class="font-mono-tech text-[10px] font-bold uppercase tracking-[0.18em] text-[var(--blue)] mb-1.5">
                    03 / Jadwal Resmi
                </p>
                <h2 class="font-display font-extrabold uppercase text-3xl text-[#070e1f] tracking-tight leading-none">
                    Jadwal Pertandingan Terdekat
                </h2>
            </div>

            <a href="{{ route('public.schedule') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#070e1f] hover:text-[var(--blue)] transition-colors">
                <span>Semua jadwal</span>
                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>

        @if ($upcomingPhases->count() > 1)
            <div class="flex flex-wrap items-center gap-1.5 mb-5">
                <button
                    type="button"
                    @click="selectedPhase = 'all'"
                    :class="selectedPhase === 'all' ? 'bg-[#070e1f] text-white border-[#070e1f]' : 'bg-[#f6f8fc] text-[#475569] border-[#e0e6f0] hover:border-[#070e1f]/40'"
                    class="px-3.5 py-1.5 rounded-full border font-mono-tech text-[10px] font-bold uppercase tracking-wider transition-colors cursor-pointer"
                >
                    Semua ({{ $upcoming->count() }})
                </button>
                @foreach ($upcomingPhases as $ph)
                    <button
                        type="button"
                        @click="selectedPhase = '{{ $ph['key'] }}'"
                        :class="selectedPhase === '{{ $ph['key'] }}' ? 'bg-[#070e1f] text-white border-[#070e1f]' : 'bg-[#f6f8fc] text-[#475569] border-[#e0e6f0] hover:border-[#070e1f]/40'"
                        class="px-3.5 py-1.5 rounded-full border font-mono-tech text-[10px] font-bold uppercase tracking-wider transition-colors cursor-pointer"
                    >
                        {{ $ph['label'] }}
                    </button>
                @endforeach
            </div>
        @endif

        <div class="divide-y divide-[#edf1f8]">
            @forelse ($upcoming as $m)
                <div
                    x-show="selectedPhase === 'all' || selectedPhase === '{{ $m->phase->value }}'"
                    class="group py-4 first:pt-1 last:pb-1 flex flex-wrap items-center justify-between gap-4 hover:bg-[#f8faff] -mx-3 px-3 rounded-xl transition-colors"
                >
                    <div class="flex items-center gap-3.5 min-w-0 flex-1">
                        <div class="w-12 h-12 rounded-xl bg-[#f3f6fc] border border-[#e2e8f2] group-hover:bg-[#070e1f] group-hover:text-[#d4f653] group-hover:border-[#070e1f] flex flex-col items-center justify-center shrink-0 transition-colors">
                            <span class="font-mono-tech text-[9px] uppercase opacity-70 leading-none">MTC</span>
                            <span class="font-display font-extrabold text-lg leading-none mt-0.5">#{{ $m->match_number }}</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="font-mono-tech text-[10px] font-semibold uppercase tracking-wider text-[#64748b] mb-1">
                                {{ $m->phase->label() }}
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs sm:text-sm font-extrabold text-[#070e1f]">
                                <span>{{ $m->teamDisplayName('home') }}</span>
                                <span class="font-mono-tech text-[10px] font-bold px-1.5 py-0.5 rounded bg-[#eef2fa] text-[#5b6b86]">VS</span>
                                <span>{{ $m->teamDisplayName('away') }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <div class="text-right text-[11px]">
                            <div class="font-bold text-[#070e1f]">
                                {{ $m->scheduled_date ? $m->scheduled_date->format('d M Y') : 'Jadwal menyusul' }}
                            </div>
                            <div class="font-mono-tech text-[10px] text-[#71809a]">
                                {{ $m->start_time ? $m->start_time.' '.$m->timezoneLabel() : 'TBA' }} · {{ $m->venue ?: 'SMKN 2 Garut' }}
                            </div>
                        </div>

                        <a
                            href="{{ route('public.tickets') }}"
                            title="Booking tiket untuk laga ini"
                            class="w-9 h-9 rounded-full border border-[#dce3f0] text-[#475569] hover:border-[#070e1f] hover:bg-[#070e1f] hover:text-[#d4f653] grid place-items-center transition-colors"
                        >
                            <i data-lucide="ticket" class="w-4 h-4"></i>
                        </a>
                    </div>
                </div>
            @empty
                <div class="py-10 text-center text-xs text-[#71809a]">
                    Jadwal resmi pertandingan mendatang akan segera diumumkan panitia.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Right: Editorial Press Dispatch & Announcements --}}
    <div
        class="bg-white border border-[#e0e6f0] rounded-3xl p-5 sm:p-7"
        data-reveal
        style="--reveal-delay: 80ms;"
        x-data="{ openId: null }"
    >
        <div class="flex flex-wrap items-end justify-between gap-3 pb-5 border-b border-[#edf1f8] mb-5">
            <div>
                <p class="font-mono-tech text-[10px] font-bold uppercase tracking-[0.18em] text-[var(--blue)] mb-1.5">
                    04 / Informasi Panitia
                </p>
                <h2 class="font-display font-extrabold uppercase text-3xl text-[#070e1f] tracking-tight leading-none">
                    Pengumuman &amp; Berita
                </h2>
            </div>

            <a href="{{ route('public.news') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#070e1f] hover:text-[var(--blue)] transition-colors">
                <span>Semua</span>
                <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
            </a>
        </div>

        <div class="divide-y divide-[#edf1f8]">
            @forelse ($latestNews as $post)
                <article class="py-4 first:pt-1 last:pb-1">
                    <div class="font-mono-tech text-[10px] font-semibold uppercase tracking-wider text-[#71809a] mb-1.5">
                        {{ $post->created_at->format('d M Y') }}
                    </div>
                    <h3 class="font-extrabold text-sm text-[#070e1f] leading-snug">{{ $post->title }}</h3>

                    <p
                        class="text-xs text-[#5b6b86] mt-2 leading-relaxed"
                        :class="openId === {{ $post->id }} ? '' : 'line-clamp-3'"
                    >
                        {{ $post->body }}
                    </p>

                    @if (mb_strlen($post->body) > 130)
                        <button
                            type="button"
                            @click="openId = openId === {{ $post->id }} ? null : {{ $post->id }}"
                            class="mt-2.5 inline-flex items-center gap-1 font-mono-tech text-[10px] font-bold uppercase tracking-wider text-[var(--blue)] hover:text-[#070e1f] cursor-pointer"
                        >
                            <span x-text="openId === {{ $post->id }} ? 'Tutup ringkasan' : 'Baca selengkapnya'"></span>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 transition-transform duration-150" :class="openId === {{ $post->id }} ? 'rotate-180' : ''"></i>
                        </button>
                    @endif
                </article>
            @empty
                <div class="py-10 text-center text-xs text-[#71809a]">
                    Belum ada pengumuman terbaru dari panitia.
                </div>
            @endforelse
        </div>
    </div>
</section>
