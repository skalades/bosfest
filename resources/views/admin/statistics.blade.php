<x-layouts.admin
    title="Statistik Turnamen"
    eyebrow="DATA & LAYANAN · ANALITIK"
    subtitle="Ringkasan progres pertandingan, pengesahan hasil resmi, dan produktivitas gol per fase knockout."
>
    @php
        $completionPercent = $matchCount > 0 ? (int) round(($approvedCount / $matchCount) * 100) : 0;
        $avgGoals = $approvedCount > 0 ? number_format($totalGoals / $approvedCount, 2) : '0.00';
    @endphp

    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-5 sm:mb-6">
        <x-ui.stat-card label="Tim Peserta" :value="$teamCount" hint="36 tim fase knockout" icon="users" accent="navy" />
        <x-ui.stat-card label="Total Pertandingan" :value="$matchCount" hint="{{ $liveCount }} sedang berlangsung" icon="git-branch" accent="blue" />
        <x-ui.stat-card label="Hasil Disahkan" :value="$approvedCount.' / '.$matchCount" hint="{{ $completionPercent }}% turnamen rampung" icon="badge-check" accent="emerald" :progress="$completionPercent" />
        <x-ui.stat-card label="Total Gol Tercatat" :value="$totalGoals" hint="Rata-rata {{ $avgGoals }} gol / laga sah" icon="target" accent="amber" />
    </div>

    <x-ui.card title="Ringkasan Progres Per Fase Pertandingan" subtitle="Distribusi jumlah laga, penjadwalan, pengesahan hasil, dan produktivitas gol." icon="chart-no-axes-column" :padded="false">
        {{-- Mobile Card Breakdown (Zero Horizontal Scroll) --}}
        <div class="sm:hidden divide-y divide-[#edf1f7]">
            @foreach ($phaseSummary as $row)
                @php
                    $pct = $row['percent'] ?? ($row['total'] > 0 ? (int) round(($row['approved'] / $row['total']) * 100) : 0);
                    $isComplete = $row['approved'] === $row['total'] && $row['total'] > 0;
                @endphp
                <div class="p-4 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-extrabold text-[13px] text-[#101d3b]">{{ $row['label'] }}</span>
                        <x-ui.badge :variant="$isComplete ? 'success' : 'info'">{{ $row['approved'] }} / {{ $row['total'] }} sah</x-ui.badge>
                    </div>
                    <div class="h-2 w-full rounded-full bg-[#edf1f7] overflow-hidden">
                        <div class="h-full rounded-full {{ $isComplete ? 'bg-[#168b67]' : 'bg-[var(--blue)]' }}" style="width: {{ $pct }}%"></div>
                    </div>
                    <div class="flex items-center justify-between text-xs text-[#64748b] tabular-nums">
                        <span>{{ $row['scheduled'] }}/{{ $row['total'] }} terjadwal</span>
                        <span class="font-extrabold text-[var(--blue)]">{{ $row['goals'] }} gol</span>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Tablet & Desktop Table --}}
        <div class="hidden sm:block">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Fase Knockout</th>
                        <th class="text-center">Total Laga</th>
                        <th class="text-center">Terjadwal</th>
                        <th>Progres Pengesahan</th>
                        <th class="text-right">Total Gol</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($phaseSummary as $row)
                        @php
                            $pct = $row['percent'] ?? ($row['total'] > 0 ? (int) round(($row['approved'] / $row['total']) * 100) : 0);
                            $isComplete = $row['approved'] === $row['total'] && $row['total'] > 0;
                        @endphp
                        <tr>
                            <td class="font-extrabold text-[#101d3b]">{{ $row['label'] }}</td>
                            <td class="text-center font-bold tabular-nums whitespace-nowrap">{{ $row['total'] }}</td>
                            <td class="text-center tabular-nums text-[#475569] whitespace-nowrap">{{ $row['scheduled'] }}</td>
                            <td>
                                <div class="flex items-center gap-3">
                                    <div class="h-2 flex-1 rounded-full bg-[#edf1f7] overflow-hidden">
                                        <div class="h-full rounded-full {{ $isComplete ? 'bg-[#168b67]' : 'bg-[var(--blue)]' }}" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <x-ui.badge :variant="$isComplete ? 'success' : 'info'">
                                        {{ $row['approved'] }} / {{ $row['total'] }}
                                    </x-ui.badge>
                                </div>
                            </td>
                            <td class="text-right font-extrabold tabular-nums text-[var(--blue)] whitespace-nowrap">{{ $row['goals'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ui.card>
</x-layouts.admin>
