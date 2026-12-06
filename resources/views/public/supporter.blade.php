<x-layouts.public title="Best Supporter">
    <x-ui.card title="Klasemen Resmi Best Supporter" subtitle="Penilaian resmi juri panitia berdasarkan 7 kategori.">
        @if ($board && $board->is_published)
            @php $topThree = $board->scores->take(3); @endphp
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 mb-5">
                @foreach ($topThree as $pos => $s)
                    <div class="rounded-xl border border-[#e4e9f2] bg-[#f8faff] p-4">
                        <div class="text-[10px] font-extrabold uppercase tracking-widest text-[var(--blue)]">PERINGKAT {{ $pos + 1 }}</div>
                        <div class="text-base font-extrabold text-[#192744] mt-1">{{ $s->school_name }}</div>
                        <div class="text-xs font-bold text-[#71809a] mt-0.5">Total Skor: <span class="text-[#192744]">{{ $s->total_score }}</span></div>
                    </div>
                @endforeach
            </div>

            <div class="supporter-scroll">
                <table class="supporter-grid">
                    <thead>
                        <tr>
                            <th class="w-14">Rank</th>
                            <th class="min-w-[200px] text-left">Nama Sekolah</th>
                            @foreach ($categories as $label)
                                <th>{{ $label }}</th>
                            @endforeach
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($board->scores as $i => $s)
                            <tr>
                                <td class="font-extrabold">{{ $i + 1 }}</td>
                                <td class="text-left font-bold text-[#192744]">{{ $s->school_name }}</td>
                                <td>{{ $s->attendance }}</td>
                                <td>{{ $s->chants }}</td>
                                <td>{{ $s->choreography }}</td>
                                <td>{{ $s->outfit }}</td>
                                <td>{{ $s->mascot }}</td>
                                <td>{{ $s->sportsmanship }}</td>
                                <td>{{ $s->teachers }}</td>
                                <td class="font-extrabold text-[#253eae]">{{ $s->total_score }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-ui.alert>
                Hasil penilaian Best Supporter saat ini belum dipublikasikan oleh panitia. Silakan periksa kembali secara berkala.
            </x-ui.alert>
        @endif
    </x-ui.card>
</x-layouts.public>
