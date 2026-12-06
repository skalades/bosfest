@php
    /** @var \App\Models\GameMatch $m */
    $m = $report['match'];
    $t = $report['tournament'];
    $dateText = $m->scheduled_date ? $m->scheduled_date->translatedFormat('d F Y') : 'Belum diisi';
    $timeText = $m->start_time
        ? $m->start_time.($m->end_time ? '–'.$m->end_time : '').' '.$m->timezoneLabel()
        : 'Belum diisi';
@endphp

<div class="grid grid-cols-3 items-center border-b-2 border-[#243756] pb-2 mb-2">
    <div class="text-xs font-extrabold flex items-center gap-2">
        @if ($t->logoUrl())
            <img src="{{ $t->logoUrl() }}" alt="Logo kompetisi" class="w-9 h-9 object-contain">
        @endif
        <span>{{ $t->name }}</span>
    </div>
    <div class="text-center">
        <h2 class="text-lg font-extrabold tracking-wider m-0">LAPORAN PERTANDINGAN</h2>
        <span class="text-[10px] text-[#53647d]">Dokumen Resmi Satu Pertandingan</span>
    </div>
    <div class="text-right text-xs">
        Status: <strong>{{ $m->statusLabel() }}</strong>
    </div>
</div>

{{-- Match Metadata --}}
<div class="grid grid-cols-5 border border-[#8190aa] mb-2 text-[10px]">
    <div class="p-1.5 border-r border-[#8190aa]"><small class="block text-[#53647d] font-bold">Nomor Match</small>#{{ $m->match_number }}</div>
    <div class="p-1.5 border-r border-[#8190aa]"><small class="block text-[#53647d] font-bold">Fase</small>{{ $m->phase->label() }}</div>
    <div class="p-1.5 border-r border-[#8190aa]"><small class="block text-[#53647d] font-bold">Tanggal</small>{{ $dateText }}</div>
    <div class="p-1.5 border-r border-[#8190aa]"><small class="block text-[#53647d] font-bold">Waktu</small>{{ $timeText }}</div>
    <div class="p-1.5"><small class="block text-[#53647d] font-bold">Venue</small>{{ $m->venue ?: 'Belum diisi' }}</div>
</div>

{{-- Score Summary --}}
<div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 text-center bg-[#f1f5fd] border border-[#8190aa] p-2 mb-2">
    <div class="text-sm font-extrabold">{{ $report['sides']['home']['name'] }}</div>
    <div>
        <div class="text-2xl font-extrabold">{{ $m->hasPlayed() ? $m->home_score.' — '.$m->away_score : '— — —' }}</div>
        <div class="text-[10px] font-bold text-[#475569]">
            {{ $m->statusLabel() }} · Durasi {{ $m->elapsed_seconds > 0 ? intdiv($m->elapsed_seconds, 60).' menit' : 'Belum diisi' }}
        </div>
    </div>
    <div class="text-sm font-extrabold">{{ $report['sides']['away']['name'] }}</div>
</div>

{{-- Rosters Two Columns --}}
<div class="grid grid-cols-2 gap-2 mb-2">
    @foreach (['home', 'away'] as $sideKey)
        @php $side = $report['sides'][$sideKey]; @endphp
        <div>
            <h3 class="text-[10px] font-extrabold uppercase m-0 px-2 py-1 bg-[#eaf0fa] border border-b-0 border-[#8190aa]">
                Susunan Pemain · {{ $side['label'] }} · {{ $side['name'] }}
            </h3>
            <table>
                <thead>
                    <tr>
                        <th style="width:6%">No.</th>
                        <th style="width:30%">Nama Lengkap</th>
                        <th style="width:15%">Status</th>
                        <th style="width:7%">Gol</th>
                        <th style="width:7%">KK</th>
                        <th style="width:7%">KM</th>
                        <th style="width:14%">Ganti</th>
                        <th style="width:14%">Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($side['roster'] as $p)
                        <tr>
                            <td class="text-center">{{ $p['no'] }}</td>
                            <td>{{ $p['name'] }}</td>
                            <td>{{ $p['role'] }}</td>
                            <td class="text-center">{{ $p['goals'] ?: '—' }}</td>
                            <td class="text-center">{{ $p['yellows'] ?: '—' }}</td>
                            <td class="text-center">{{ $p['reds'] ?: '—' }}</td>
                            <td>{{ $p['subs'] }}</td>
                            <td>{{ $p['notes'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="grid grid-cols-3 gap-1 border border-t-0 border-[#8190aa] px-2 py-1 text-[9px]">
                <div><strong>Manager:</strong><br>{{ $side['officials']['manager'] }}</div>
                <div><strong>Head Coach:</strong><br>{{ $side['officials']['head_coach'] }}</div>
                <div><strong>Official:</strong><br>{{ $side['officials']['official'] }}</div>
            </div>
        </div>
    @endforeach
</div>

{{-- Timeline --}}
<div class="mb-2">
    <h3 class="text-[10px] font-extrabold uppercase m-0 px-2 py-1 bg-[#eaf0fa] border border-b-0 border-[#8190aa]">
        Kejadian Pertandingan Berdasarkan Waktu
    </h3>
    <table>
        <thead>
            <tr>
                <th style="width:8%">Menit</th>
                <th style="width:12%">Tim</th>
                <th style="width:16%">Kejadian</th>
                <th style="width:24%">Pemain</th>
                <th style="width:40%">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($m->events as $ev)
                <tr>
                    <td class="text-center">{{ $ev->minute }}′</td>
                    <td>{{ $ev->side === 'home' ? 'Home' : 'Away' }}</td>
                    <td>{{ $ev->event_type->label() }}</td>
                    <td>{{ $ev->player_name ?: '—' }}</td>
                    <td>{{ trim(($ev->secondary_player_name ? 'Masuk: '.$ev->secondary_player_name.'. ' : '').($ev->extra_note ?? '')) ?: '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-[#71809a]">Belum ada kejadian tercatat</td></tr>
            @endforelse
            <tr>
                <td class="text-center">—</td>
                <td>—</td>
                <td>Extra time</td>
                <td colspan="2">{{ in_array($m->stage->value, ['extra_time', 'penalties'], true) ? 'Tercatat · '.$t->extra_duration.' menit per babak' : 'Tidak ada' }}</td>
            </tr>
            <tr>
                <td class="text-center">—</td>
                <td>—</td>
                <td>Adu penalti</td>
                <td colspan="2">{{ ($m->stage->value === 'penalties' || $m->pen_home > 0 || $m->pen_away > 0) ? "{$m->pen_home} – {$m->pen_away}" : 'Tidak ada' }}</td>
            </tr>
        </tbody>
    </table>
</div>

{{-- Commissioner Note --}}
<div class="mb-2">
    <h3 class="text-[10px] font-extrabold uppercase m-0 px-2 py-1 bg-[#eaf0fa] border border-b-0 border-[#8190aa]">
        Catatan Komisaris Pertandingan / DSP
    </h3>
    <div class="border border-t-0 border-[#8190aa] p-1.5 min-h-[26px] text-[10px]">
        {{ $report['referee_notes'] }}
    </div>
</div>

{{-- Signatures --}}
<div>
    <h3 class="text-[10px] font-extrabold uppercase m-0 px-2 py-1 bg-[#eaf0fa] border border-b-0 border-[#8190aa]">
        Pengesahan Resmi
    </h3>
    <div class="grid grid-cols-3 gap-2 pt-1.5 text-[10px]">
        <div class="border border-[#8190aa] text-center p-2 min-h-[58px] flex flex-col justify-between">
            <div class="font-bold">Perwakilan Tim Home</div>
            <div class="border-t border-[#8190aa] pt-1 mt-6 text-[9px] text-[#53647d]">Nama &amp; Tanda Tangan</div>
        </div>
        <div class="border border-[#8190aa] text-center p-2 min-h-[58px] flex flex-col justify-between">
            <div class="font-bold">Komisaris Pertandingan</div>
            <div class="border-t border-[#8190aa] pt-1 mt-6 text-[9px] text-[#53647d]">
                {{ $m->is_approved ? 'Disahkan oleh '.($m->approver?->name ?? 'Match Commissioner') : 'Belum disahkan' }}
            </div>
        </div>
        <div class="border border-[#8190aa] text-center p-2 min-h-[58px] flex flex-col justify-between">
            <div class="font-bold">Perwakilan Tim Away</div>
            <div class="border-t border-[#8190aa] pt-1 mt-6 text-[9px] text-[#53647d]">Nama &amp; Tanda Tangan</div>
        </div>
    </div>
</div>
