<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Pertandingan #{{ $report['match']->match_number }}</title>
    <style>
        @page { size: A4 landscape; margin: 8mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #192744; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        th, td { border: 1px solid #8190aa; padding: 2.5px 4px; vertical-align: top; }
        th { background: #f1f5fa; color: #243756; font-weight: bold; text-align: left; }
        .center { text-align: center; }
        .right { text-align: right; }
        .section-bar { background: #eaf0fa; border: 1px solid #8190aa; border-bottom: 0; padding: 3px 6px; font-weight: bold; text-transform: uppercase; font-size: 9px; }
        .score-box { background: #f1f5fd; border: 1px solid #8190aa; padding: 6px; margin-bottom: 6px; }
        .no-border td { border: 0; padding: 2px; }
    </style>
</head>
<body>
@php
    $m = $report['match'];
    $t = $report['tournament'];
    $dateText = $m->scheduled_date ? $m->scheduled_date->format('d F Y') : 'Belum diisi';
    $timeText = $m->start_time ? $m->start_time.($m->end_time ? '–'.$m->end_time : '').' '.$m->timezoneLabel() : 'Belum diisi';
    $localLogoFile = ($t->logo_path && ! str_starts_with($t->logo_path, 'http://') && ! str_starts_with($t->logo_path, 'https://'))
        ? storage_path('app/public/'.$t->logo_path)
        : null;
    $hasLocalLogo = $localLogoFile && is_file($localLogoFile);
@endphp

<table class="no-border" style="border-bottom: 2px solid #243756; margin-bottom: 6px;">
    <tr>
        <td style="width:30%; font-weight:bold; font-size:11px; vertical-align:middle;">
            @if ($hasLocalLogo)
                <img src="{{ $localLogoFile }}" alt="Logo" style="height:26px; vertical-align:middle; margin-right:6px;">
            @endif
            <span>{{ $t->name }}</span>
        </td>
        <td style="width:40%;" class="center">
            <div style="font-size:15px; font-weight:bold; letter-spacing:1px;">LAPORAN PERTANDINGAN</div>
            <div style="font-size:8.5px; color:#53647d;">Dokumen Resmi Satu Pertandingan</div>
        </td>
        <td style="width:30%;" class="right">Status: <strong>{{ $m->statusLabel() }}</strong></td>
    </tr>
</table>

<table>
    <tr>
        <td style="width:16%"><strong>Nomor Match:</strong><br>#{{ $m->match_number }}</td>
        <td style="width:20%"><strong>Fase:</strong><br>{{ $m->phase->label() }}</td>
        <td style="width:20%"><strong>Tanggal:</strong><br>{{ $dateText }}</td>
        <td style="width:20%"><strong>Waktu:</strong><br>{{ $timeText }}</td>
        <td style="width:24%"><strong>Venue:</strong><br>{{ $m->venue ?: 'Belum diisi' }}</td>
    </tr>
</table>

<div class="score-box">
    <table class="no-border" style="margin:0;">
        <tr>
            <td style="width:38%; font-size:12px; font-weight:bold;" class="center">{{ $report['sides']['home']['name'] }}</td>
            <td style="width:24%;" class="center">
                <div style="font-size:18px; font-weight:bold;">{{ $m->hasPlayed() ? $m->home_score.' — '.$m->away_score : '— — —' }}</div>
                <div style="font-size:8.5px;">{{ $m->statusLabel() }} · Durasi {{ $m->elapsed_seconds > 0 ? intdiv($m->elapsed_seconds, 60).' menit' : 'Belum diisi' }}</div>
            </td>
            <td style="width:38%; font-size:12px; font-weight:bold;" class="center">{{ $report['sides']['away']['name'] }}</td>
        </tr>
    </table>
</div>

<table class="no-border" style="margin-bottom:6px;">
    <tr>
        @foreach (['home', 'away'] as $sideKey)
            @php $side = $report['sides'][$sideKey]; @endphp
            <td style="width:50%; padding: 0 {{ $sideKey === 'home' ? '4px 0 0' : '0 0 4px' }};">
                <div class="section-bar">Susunan Pemain · {{ $side['label'] }} · {{ $side['name'] }}</div>
                <table style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th style="width:6%">No</th>
                            <th style="width:34%">Nama Lengkap</th>
                            <th style="width:16%">Status</th>
                            <th style="width:7%">Gol</th>
                            <th style="width:6%">KK</th>
                            <th style="width:6%">KM</th>
                            <th style="width:13%">Ganti</th>
                            <th style="width:12%">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($side['roster'] as $p)
                            <tr>
                                <td class="center">{{ $p['no'] }}</td>
                                <td>{{ $p['name'] }}</td>
                                <td>{{ $p['role'] }}</td>
                                <td class="center">{{ $p['goals'] ?: '—' }}</td>
                                <td class="center">{{ $p['yellows'] ?: '—' }}</td>
                                <td class="center">{{ $p['reds'] ?: '—' }}</td>
                                <td>{{ $p['subs'] }}</td>
                                <td>{{ $p['notes'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <table>
                    <tr>
                        <td style="width:33%"><strong>Manager:</strong> {{ $side['officials']['manager'] }}</td>
                        <td style="width:33%"><strong>Head Coach:</strong> {{ $side['officials']['head_coach'] }}</td>
                        <td style="width:34%"><strong>Official:</strong> {{ $side['officials']['official'] }}</td>
                    </tr>
                </table>
            </td>
        @endforeach
    </tr>
</table>

<div class="section-bar">Kejadian Pertandingan Berdasarkan Waktu</div>
<table>
    <thead>
        <tr>
            <th style="width:8%">Menit</th>
            <th style="width:10%">Tim</th>
            <th style="width:16%">Kejadian</th>
            <th style="width:24%">Pemain</th>
            <th style="width:42%">Keterangan</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($m->events as $ev)
            <tr>
                <td class="center">{{ $ev->minute }}′</td>
                <td>{{ $ev->side === 'home' ? 'Home' : 'Away' }}</td>
                <td>{{ $ev->event_type->label() }}</td>
                <td>{{ $ev->player_name ?: '—' }}</td>
                <td>{{ trim(($ev->secondary_player_name ? 'Masuk: '.$ev->secondary_player_name.'. ' : '').($ev->extra_note ?? '')) ?: '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="center">Belum ada kejadian tercatat</td></tr>
        @endforelse
        <tr>
            <td class="center">—</td><td>—</td><td>Extra Time / Penalti</td>
            <td colspan="2">
                Extra time: {{ in_array($m->stage->value, ['extra_time', 'penalties'], true) ? $t->extra_duration.' menit/babak' : 'Tidak ada' }} ·
                Adu penalti: {{ ($m->stage->value === 'penalties' || $m->pen_home > 0 || $m->pen_away > 0) ? "{$m->pen_home} – {$m->pen_away}" : 'Tidak ada' }}
            </td>
        </tr>
    </tbody>
</table>

<div class="section-bar">Catatan Komisaris Pertandingan / DSP</div>
<div style="border: 1px solid #8190aa; border-top: 0; padding: 4px 6px; margin-bottom: 6px;">{{ $report['referee_notes'] }}</div>

<table>
    <tr>
        <td style="width:33%; height:44px; text-align:center;">
            <strong>Perwakilan Tim Home</strong><br><br><br>_________________________
        </td>
        <td style="width:34%; height:44px; text-align:center;">
            <strong>Komisaris Pertandingan</strong><br><br><br>
            {{ $m->is_approved ? ($m->approver?->name ?? 'Disahkan') : 'Belum disahkan' }}
        </td>
        <td style="width:33%; height:44px; text-align:center;">
            <strong>Perwakilan Tim Away</strong><br><br><br>_________________________
        </td>
    </tr>
</table>
</body>
</html>
