@props(['teams' => collect()])

@if ($teams->isNotEmpty())
    <section class="bg-[#0b152c] border-b border-white/10 py-3.5 overflow-hidden text-white">
        <div class="max-w-7xl mx-auto px-4 lg:px-6 flex items-center gap-5">
            <div class="hidden sm:flex items-center gap-2 shrink-0 pr-5 border-r border-white/12">
                <span class="w-1.5 h-1.5 rounded-full bg-[#d4f653]"></span>
                <span class="font-mono-tech text-[10px] font-bold tracking-[0.16em] uppercase text-[#a6badf]">
                    {{ $teams->count() }} Sekolah Peserta
                </span>
            </div>

            <div class="marquee-wrapper flex-1 overflow-hidden">
                <div class="marquee-track items-center gap-7">
                    @for ($loopPass = 0; $loopPass < 2; $loopPass++)
                        @foreach ($teams as $team)
                            <div class="inline-flex items-center gap-2 shrink-0 cursor-default">
                                <span class="font-display font-bold tracking-[0.04em] uppercase text-sm text-white/90 whitespace-nowrap">
                                    {{ $team->name }}
                                </span>
                                @if ($team->pool_number)
                                    <span class="font-mono-tech text-[10px] px-1.5 py-0.5 rounded bg-white/8 text-[#9cb2d8]">
                                        P{{ $team->pool_number }}
                                    </span>
                                @endif
                                <span class="text-white/20 ml-5 font-mono-tech text-[10px]" aria-hidden="true">/</span>
                            </div>
                        @endforeach
                    @endfor
                </div>
            </div>
        </div>
    </section>
@endif
