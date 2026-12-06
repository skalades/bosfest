<x-layouts.public title="Jadwal & Hasil Resmi">
    <x-ui.card title="Jadwal & Hasil Resmi Pertandingan" subtitle="Hanya menampilkan jadwal dan hasil yang telah dipublikasikan secara resmi oleh panitia.">
        <form method="GET" action="{{ route('public.schedule') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-5">
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama sekolah / nomor match / venue..."
                   class="rounded-lg border border-[#dfe5ee] px-3 py-2 text-xs">
            <select name="phase" class="rounded-lg border border-[#dfe5ee] px-3 py-2 text-xs">
                <option value="">Semua Fase</option>
                @foreach ($phases as $p)
                    <option value="{{ $p->value }}" @selected($phase === $p->value)>{{ $p->label() }}</option>
                @endforeach
            </select>
            <div class="flex gap-2">
                <x-ui.button type="submit" size="sm">Filter</x-ui.button>
                <a href="{{ route('public.schedule') }}" class="inline-flex items-center px-3 py-1.5 rounded-[9px] border border-[#e4e9f2] text-xs font-bold text-[#27375b]">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse whitespace-nowrap text-xs">
                <thead>
                    <tr class="bg-[#fafbfe] text-[#8290a8] text-[10px] uppercase tracking-wider">
                        <th class="py-3 px-3 border-b border-[#edf0f5]">Match</th>
                        <th class="py-3 px-3 border-b border-[#edf0f5]">Fase</th>
                        <th class="py-3 px-3 border-b border-[#edf0f5]">Home</th>
                        <th class="py-3 px-3 border-b border-[#edf0f5]">Skor</th>
                        <th class="py-3 px-3 border-b border-[#edf0f5]">Away</th>
                        <th class="py-3 px-3 border-b border-[#edf0f5]">Jadwal</th>
                        <th class="py-3 px-3 border-b border-[#edf0f5]">Venue</th>
                        <th class="py-3 px-3 border-b border-[#edf0f5]">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($matches as $m)
                        <tr class="border-b border-[#edf0f5] last:border-0 hover:bg-[#f9fbff]">
                            <td class="py-3 px-3 font-extrabold text-[var(--blue)]">#{{ $m->match_number }}</td>
                            <td class="py-3 px-3">{{ $m->phase->label() }}</td>
                            <td class="py-3 px-3 font-bold">{{ $m->teamDisplayName('home') }}</td>
                            <td class="py-3 px-3 font-extrabold tabular-nums">
                                @if ($m->public_result && $m->is_approved)
                                    {{ $m->home_score }} : {{ $m->away_score }}
                                    @if ($m->pen_home || $m->pen_away)
                                        <span class="text-[10px] text-[#a86e13]">(Pen {{ $m->pen_home }}-{{ $m->pen_away }})</span>
                                    @endif
                                @else
                                    — : —
                                @endif
                            </td>
                            <td class="py-3 px-3 font-bold">{{ $m->teamDisplayName('away') }}</td>
                            <td class="py-3 px-3 text-[#475569]">
                                {{ $m->public_schedule && $m->scheduled_date ? $m->scheduled_date->format('d M Y').' '.($m->start_time ?? '').' '.$m->timezoneLabel() : 'Menyusul' }}
                            </td>
                            <td class="py-3 px-3">{{ $m->public_schedule && $m->venue ? $m->venue : '—' }}</td>
                            <td class="py-3 px-3">
                                <x-ui.badge :variant="$m->is_approved && $m->public_result ? 'success' : $m->statusVariant()">
                                    {{ $m->is_approved && $m->public_result ? 'Hasil Resmi' : $m->status->label() }}
                                </x-ui.badge>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-6 text-center text-[#71809a]">Belum ada pertandingan yang dipublikasikan sesuai filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ui.card>
</x-layouts.public>
