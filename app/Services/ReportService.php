<?php

namespace App\Services;

use App\Enums\MatchEventType;
use App\Models\GameMatch;
use App\Models\MatchEvent;

class ReportService
{
    /**
     * Build structured match report data for A4 landscape preview, print, and PDF export.
     *
     * @return array<string, mixed>
     */
    public function buildMatchReport(GameMatch $match): array
    {
        $match->load([
            'tournament',
            'homeTeam.players',
            'homeTeam.officials',
            'awayTeam.players',
            'awayTeam.officials',
            'events',
            'approver',
        ]);

        $sides = [];
        foreach (['home' => $match->homeTeam, 'away' => $match->awayTeam] as $sideKey => $team) {
            $sideEvents = $match->events->where('side', $sideKey);
            $roster = [];

            for ($i = 1; $i <= 12; $i++) {
                $player = $team?->players->firstWhere('order_no', $i);
                $pName = $player?->full_name ?: '';

                $playerEvents = $player
                    ? $sideEvents->filter(fn (MatchEvent $e) => $e->player_id === $player->id || ($pName !== '' && $e->player_name === $pName))
                    : collect();

                $subs = $player
                    ? $sideEvents
                        ->where('event_type', MatchEventType::SUBSTITUTION)
                        ->filter(fn (MatchEvent $e) => $e->player_id === $player->id || $e->secondary_player_id === $player->id)
                        ->map(fn (MatchEvent $e) => "{$e->minute}′ ".($e->player_id === $player->id ? 'Keluar' : 'Masuk'))
                        ->implode(', ')
                    : '';

                $notes = $playerEvents
                    ->where('event_type', MatchEventType::REFEREE_NOTE)
                    ->pluck('extra_note')
                    ->filter()
                    ->implode('; ');

                $roster[] = [
                    'no' => $i,
                    'name' => $pName !== '' ? $pName : 'Belum diisi',
                    'role' => $i <= 5 ? 'Pemain Utama' : 'Cadangan',
                    'goals' => $playerEvents->where('event_type', MatchEventType::GOAL)->count(),
                    'yellows' => $playerEvents->where('event_type', MatchEventType::YELLOW_CARD)->count(),
                    'reds' => $playerEvents->where('event_type', MatchEventType::RED_CARD)->count(),
                    'subs' => $subs !== '' ? $subs : '—',
                    'notes' => $notes !== '' ? $notes : '—',
                ];
            }

            $officials = [
                'manager' => $team?->officials->firstWhere('role', 'manager')?->full_name ?: 'Belum diisi',
                'head_coach' => $team?->officials->firstWhere('role', 'head_coach')?->full_name ?: 'Belum diisi',
                'official' => $team?->officials->firstWhere('role', 'official')?->full_name ?: 'Belum diisi',
            ];

            $sides[$sideKey] = [
                'team' => $team,
                'label' => $sideKey === 'home' ? 'Home' : 'Away',
                'name' => $team?->name ?: ($sideKey === 'home' ? 'Home · Belum diisi' : 'Away · Belum diisi'),
                'roster' => $roster,
                'officials' => $officials,
            ];
        }

        $refereeNotes = collect([$match->dsp_note])
            ->merge($match->events->where('event_type', MatchEventType::REFEREE_NOTE)->pluck('extra_note'))
            ->filter()
            ->implode(' · ');

        return [
            'match' => $match,
            'tournament' => $match->tournament,
            'sides' => $sides,
            'referee_notes' => $refereeNotes !== '' ? $refereeNotes : 'Belum diisi',
            'plain_summary' => $this->plainTextSummary($match),
        ];
    }

    public function plainTextSummary(GameMatch $match): string
    {
        $score = $match->hasPlayed() ? "{$match->home_score}–{$match->away_score}" : 'Belum diisi';
        $date = $match->scheduled_date ? $match->scheduled_date->format('Y-m-d').' '.($match->start_time ?? '') : 'Belum diisi';
        $duration = $match->elapsed_seconds > 0 ? intdiv($match->elapsed_seconds, 60).' menit' : 'Belum diisi';
        $pen = ($match->pen_home || $match->pen_away) ? "{$match->pen_home}–{$match->pen_away}" : 'Belum diisi';

        $events = $match->events
            ->map(fn (MatchEvent $e) => "{$e->minute}′ {$e->event_type->label()} (".($e->side === 'home' ? 'Home' : 'Away').") {$e->player_name}")
            ->implode('; ');

        return "LAPORAN PERTANDINGAN #{$match->match_number} · {$match->phase->label()}\n"
            ."{$match->teamDisplayName('home')} {$score} {$match->teamDisplayName('away')}\n"
            ."Tanggal: {$date} · Status: {$match->statusLabel()}\n"
            ."Durasi: {$duration} · Adu penalti: {$pen}\n"
            .'Kejadian: '.($events !== '' ? $events : 'Belum diisi');
    }
}
