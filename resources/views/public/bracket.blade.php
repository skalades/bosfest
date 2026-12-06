<x-layouts.public title="Bracket Knockout 36 Besar">
    @php
        $summary = $board['summary'] ?? ['total' => 36, 'completed' => 0, 'live' => 0, 'teams' => 36];
    @endphp

    {{-- Clean Editorial Header matching Landing & Login --}}
    <section class="editorial-arena relative rounded-2xl text-white p-6 sm:p-7 mb-5 overflow-hidden border border-white/10">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div>
                <p class="text-[11px] font-bold tracking-[0.16em] uppercase text-[#8ea6d2] mb-2">
                    FASE KNOCKOUT · 36 BESAR
                </p>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight text-white">
                    Bagan Knockout {{ $tournament->name ?? 'STM CUP 2026' }}
                </h1>
                <p class="text-xs sm:text-sm text-[#a8badb] mt-1.5 max-w-2xl">
                    Telusuri jalur 36 tim dari Laga Awal hingga Grand Final. Cari nama sekolah atau arahkan kursor ke kartu laga untuk melacak jalur ke final.
                </p>
            </div>

            <dl class="flex items-center gap-6 pt-4 lg:pt-0 border-t lg:border-t-0 border-white/12 shrink-0">
                <div>
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-[#8da2c9]">Tim</dt>
                    <dd class="text-xl font-extrabold tabular-nums text-white mt-0.5">{{ $summary['teams'] }}</dd>
                </div>
                <div class="border-l border-white/12 pl-6">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-[#8da2c9]">Disahkan</dt>
                    <dd class="text-xl font-extrabold tabular-nums text-white mt-0.5">{{ $summary['completed'] }}<span class="text-xs font-semibold text-[#7f94bc]">/{{ $summary['total'] }}</span></dd>
                </div>
                <div class="border-l border-white/12 pl-6">
                    <dt class="text-[10px] font-semibold uppercase tracking-wider text-[#8da2c9]">Live</dt>
                    <dd class="text-xl font-extrabold tabular-nums {{ $summary['live'] > 0 ? 'text-red-300' : 'text-white' }} mt-0.5">{{ $summary['live'] }}</dd>
                </div>
            </dl>
        </div>
    </section>

    @include('partials.bracket-board', ['board' => $board, 'isAdmin' => false])
</x-layouts.public>
