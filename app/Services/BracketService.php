<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BracketService
{
    /**
     * Determine winning side ('home' | 'away' | null) for an approved match.
     */
    public function resolveWinningSide(GameMatch $match): ?string
    {
        if (! $match->is_approved) {
            return null;
        }

        if ($match->winner_decision && in_array($match->winner_decision, ['home', 'away'], true)) {
            return $match->winner_decision;
        }

        $h = (int) $match->home_score;
        $a = (int) $match->away_score;

        if ($h === $a) {
            $h = (int) $match->pen_home;
            $a = (int) $match->pen_away;
        }

        if ($h === $a) {
            return null;
        }

        return $h > $a ? 'home' : 'away';
    }

    /**
     * Resolve winning and losing team IDs for a match.
     *
     * @return array{winner_team_id: int|null, loser_team_id: int|null}
     */
    public function resolveOutcomeTeams(GameMatch $match): array
    {
        $side = $this->resolveWinningSide($match);

        if ($side === 'home') {
            return [
                'winner_team_id' => $match->home_team_id,
                'loser_team_id' => $match->away_team_id,
            ];
        }

        if ($side === 'away') {
            return [
                'winner_team_id' => $match->away_team_id,
                'loser_team_id' => $match->home_team_id,
            ];
        }

        return [
            'winner_team_id' => null,
            'loser_team_id' => null,
        ];
    }

    /**
     * Propagate outcome of a match to all dependent downstream matches cleanly.
     */
    public function propagateFrom(GameMatch $match): void
    {
        DB::transaction(function () use ($match) {
            $this->propagateRecursive($match->fresh());
        });
    }

    protected function propagateRecursive(GameMatch $match): void
    {
        $outcome = $this->resolveOutcomeTeams($match);

        if ($match->winner_team_id !== $outcome['winner_team_id']) {
            $match->winner_team_id = $outcome['winner_team_id'];
            $match->save();
        }

        $dependents = GameMatch::query()
            ->where('tournament_id', $match->tournament_id)
            ->where(function ($q) use ($match) {
                $q->where(function ($q2) use ($match) {
                    $q2->whereIn('home_source_type', ['winner', 'loser'])
                        ->where('home_source_ref', $match->match_number);
                })->orWhere(function ($q2) use ($match) {
                    $q2->whereIn('away_source_type', ['winner', 'loser'])
                        ->where('away_source_ref', $match->match_number);
                });
            })
            ->get();

        foreach ($dependents as $next) {
            $changed = false;

            if ($next->home_source_ref === $match->match_number && in_array($next->home_source_type, ['winner', 'loser'], true)) {
                $newTeamId = $next->home_source_type === 'winner'
                    ? $outcome['winner_team_id']
                    : $outcome['loser_team_id'];

                if ($next->home_team_id !== $newTeamId) {
                    $next->home_team_id = $newTeamId;
                    $changed = true;
                }
            }

            if ($next->away_source_ref === $match->match_number && in_array($next->away_source_type, ['winner', 'loser'], true)) {
                $newTeamId = $next->away_source_type === 'winner'
                    ? $outcome['winner_team_id']
                    : $outcome['loser_team_id'];

                if ($next->away_team_id !== $newTeamId) {
                    $next->away_team_id = $newTeamId;
                    $changed = true;
                }
            }

            if ($changed) {
                if ($next->is_locked) {
                    throw ValidationException::withMessages([
                        'match' => "Tidak dapat mengubah pemenang karena laga hilir Match #{$next->match_number} telah dikunci. Buka kunci Match #{$next->match_number} terlebih dahulu.",
                    ]);
                }

                // If an upstream team changed and the downstream match was previously approved,
                // keep consistency by clearing downstream approval.
                if ($next->is_approved) {
                    $next->is_approved = false;
                    $next->approved_by = null;
                    $next->approved_at = null;
                    $next->winner_team_id = null;
                    $next->winner_decision = null;
                }

                $next->save();
                $this->propagateRecursive($next);
            }
        }
    }

    /**
     * Canvas dimensions and card metrics for symmetric 36-position knockout bracket.
     */
    public const CANVAS_WIDTH = 2680;

    public const CANVAS_HEIGHT = 1090;

    public const CARD_WIDTH = 200;

    public const CENTER_CARD_WIDTH = 224;

    public const CARD_HEIGHT = 92;

    /**
     * Exact canvas coordinates for 36-position knockout bracket (2680 x 1090).
     *
     * @return array{x: int, y: int, side: string, w: int}
     */
    public function matchCoordinates(int $n): array
    {
        $side = ($n <= 120 || in_array($n, [129, 130, 131, 132, 137, 138, 141], true))
            ? 'left'
            : (($n >= 121 && $n <= 128) || in_array($n, [133, 134, 135, 136, 139, 140, 142], true) ? 'right' : 'center');

        if ($n <= 112) {
            $left = $n <= 110;
            $top = $n === 109 || $n === 111;

            return [
                'x' => $left ? 24 : 2456,
                'y' => $top ? 54 : 936,
                'side' => $side,
                'w' => self::CARD_WIDTH,
            ];
        }

        if ($n <= 128) {
            $left = $n <= 120;
            $i = $left ? $n - 113 : $n - 121;

            return [
                'x' => $left ? 262 : 2218,
                'y' => 82 + $i * 118,
                'side' => $side,
                'w' => self::CARD_WIDTH,
            ];
        }

        if ($n <= 136) {
            $left = $n <= 132;
            $i = $left ? $n - 129 : $n - 133;

            return [
                'x' => $left ? 500 : 1980,
                'y' => 141 + $i * 236,
                'side' => $side,
                'w' => self::CARD_WIDTH,
            ];
        }

        if ($n <= 140) {
            $left = $n <= 138;
            $i = $left ? $n - 137 : $n - 139;

            return [
                'x' => $left ? 738 : 1742,
                'y' => 259 + $i * 472,
                'side' => $side,
                'w' => self::CARD_WIDTH,
            ];
        }

        if ($n <= 142) {
            return [
                'x' => $n === 141 ? 976 : 1504,
                'y' => 495,
                'side' => $side,
                'w' => self::CARD_WIDTH,
            ];
        }

        return [
            'x' => 1228,
            'y' => $n === 144 ? 404 : 602,
            'side' => 'center',
            'w' => self::CENTER_CARD_WIDTH,
        ];
    }

    /**
     * Build complete interactive SVG bracket layout, graph edges, match inspector metadata, and podium summary.
     *
     * @return array<string, mixed>
     */
    public function buildBoardData(Tournament $tournament, bool $publicOnly = false): array
    {
        /** @var Collection<int, GameMatch> $matches */
        $matches = $tournament->matches()
            ->with(['homeTeam', 'awayTeam', 'winnerTeam'])
            ->withCount('events')
            ->get()
            ->keyBy('match_number');

        $cards = [];
        $wires = [];
        $edges = [];
        $matchesMeta = [];
        $completedCount = 0;
        $liveCount = 0;

        for ($n = 109; $n <= 144; $n++) {
            $match = $matches->get($n);
            if (! $match) {
                continue;
            }

            $pos = $this->matchCoordinates($n);
            $isLive = in_array($match->status, [MatchStatus::LIVE, MatchStatus::PAUSED], true);
            $showScore = $publicOnly
                ? ($isLive || ($match->public_result && $match->is_approved))
                : $match->hasPlayed();
            $showSchedule = ! $publicOnly || $match->public_schedule;
            $winningSide = $showScore && $match->is_approved ? $this->resolveWinningSide($match) : null;

            if ($match->is_approved) {
                $completedCount++;
            }
            if ($isLive) {
                $liveCount++;
            }

            $cards[$n] = [
                'match' => $match,
                'x' => $pos['x'],
                'y' => $pos['y'],
                'w' => $pos['w'],
                'side' => $pos['side'],
                'show_score' => $showScore,
                'show_schedule' => $showSchedule,
                'is_bye' => $match->isByeRound32(),
                'is_live' => $isLive,
                'winning_side' => $winningSide,
            ];

            $schedDate = $showSchedule && $match->scheduled_date ? $match->scheduled_date->format('d M Y') : null;
            $schedTime = $showSchedule && $match->start_time ? $match->start_time.' '.$match->timezoneLabel() : null;

            $matchesMeta[$n] = [
                'number' => $n,
                'phase_key' => $match->phase->value,
                'phase_label' => $match->phase->label(),
                'side' => $pos['side'],
                'x' => $pos['x'],
                'y' => $pos['y'],
                'w' => $pos['w'],
                'home_name' => $match->teamDisplayName('home'),
                'home_initials' => $match->homeTeam?->initials() ?? 'TBD',
                'home_slot' => $match->home_source_type === 'slot' ? $match->home_source_ref : null,
                'home_assigned' => (bool) $match->home_team_id,
                'away_name' => $match->teamDisplayName('away'),
                'away_initials' => $match->awayTeam?->initials() ?? 'TBD',
                'away_slot' => $match->away_source_type === 'slot' ? $match->away_source_ref : null,
                'away_assigned' => (bool) $match->away_team_id,
                'show_score' => $showScore,
                'home_score' => $showScore ? (int) $match->home_score : null,
                'away_score' => $showScore ? (int) $match->away_score : null,
                'pen_home' => $showScore ? (int) $match->pen_home : 0,
                'pen_away' => $showScore ? (int) $match->pen_away : 0,
                'winning_side' => $winningSide,
                'is_live' => $isLive,
                'is_approved' => (bool) $match->is_approved,
                'is_locked' => (bool) $match->is_locked,
                'can_reset' => ! $publicOnly && $match->hasResettableState(),
                'is_bye' => $match->isByeRound32(),
                'status_label' => $isLive ? ('LIVE · '.$match->formattedTimer()) : $match->statusLabel(),
                'date' => $schedDate ?? 'Jadwal menyusul',
                'time' => $schedTime ?? '—',
                'venue' => $match->venue ?: 'Lapangan Utama SMKN 2 Garut',
                'admin_url' => route('admin.live', ['match' => $n]),
                'reset_url' => ! $publicOnly ? route('admin.matches.reset', $match) : null,
                'schedule_url' => route('public.schedule', ['q' => '#'.$n]),
                'ticket_url' => route('public.tickets'),
            ];

            if ($n >= 113) {
                foreach ([
                    [$match->home_source_type, $match->home_source_ref],
                    [$match->away_source_type, $match->away_source_ref],
                ] as [$srcType, $srcRef]) {
                    if ($srcType === 'slot') {
                        continue;
                    }

                    $from = $this->matchCoordinates($srcRef);
                    $aLeft = $from['side'] === 'left';
                    $toLeft = $pos['side'] === 'left';

                    $startX = $aLeft ? $from['x'] + $from['w'] : $from['x'];
                    if ($pos['side'] === 'center') {
                        $endX = $aLeft ? $pos['x'] : $pos['x'] + $pos['w'];
                    } else {
                        $endX = $toLeft ? $pos['x'] : $pos['x'] + $pos['w'];
                    }

                    $startY = $from['y'] + (int) round(self::CARD_HEIGHT / 2);
                    $endY = $pos['y'] + (int) round(self::CARD_HEIGHT / 2);
                    $midX = round(($startX + $endX) / 2, 1);

                    // Smooth cubic Bezier connector
                    $d = "M {$startX} {$startY} C {$midX} {$startY}, {$midX} {$endY}, {$endX} {$endY}";

                    $fromMatch = $matches->get($srcRef);
                    $isCompletedWire = (bool) ($fromMatch && $fromMatch->is_approved && (! $publicOnly || $fromMatch->public_result));

                    $wires[] = [
                        'd' => $d,
                        'from' => (int) $srcRef,
                        'to' => (int) $n,
                        'is_third' => $n === 143,
                        'is_completed' => $isCompletedWire,
                    ];

                    $edges[] = ['from' => (int) $srcRef, 'to' => (int) $n, 'is_third' => $n === 143];
                }
            }
        }

        $final = $matches->get(144);
        $third = $matches->get(143);

        $finalOutcome = $final && (! $publicOnly || $final->public_result)
            ? $this->resolveOutcomeTeams($final)
            : ['winner_team_id' => null, 'loser_team_id' => null];
        $thirdOutcome = $third && (! $publicOnly || $third->public_result)
            ? $this->resolveOutcomeTeams($third)
            : ['winner_team_id' => null, 'loser_team_id' => null];

        $teamNames = Team::where('tournament_id', $tournament->id)->pluck('name', 'id');

        $podium = [
            'first' => $finalOutcome['winner_team_id'] ? ($teamNames[$finalOutcome['winner_team_id']] ?? 'Pemenang Match 144') : 'Pemenang Match 144',
            'second' => $finalOutcome['loser_team_id'] ? ($teamNames[$finalOutcome['loser_team_id']] ?? 'Kalah Match 144') : 'Kalah Match 144',
            'third' => $thirdOutcome['winner_team_id'] ? ($teamNames[$thirdOutcome['winner_team_id']] ?? 'Pemenang Match 143') : 'Pemenang Match 143',
            'fourth' => $thirdOutcome['loser_team_id'] ? ($teamNames[$thirdOutcome['loser_team_id']] ?? 'Kalah Match 143') : 'Kalah Match 143',
            'first_decided' => (bool) $finalOutcome['winner_team_id'],
            'second_decided' => (bool) $finalOutcome['loser_team_id'],
            'third_decided' => (bool) $thirdOutcome['winner_team_id'],
            'fourth_decided' => (bool) $thirdOutcome['loser_team_id'],
        ];

        $labels = [
            ['text' => 'LAGA AWAL', 'x' => 24, 'w' => self::CARD_WIDTH],
            ['text' => '32 BESAR', 'x' => 262, 'w' => self::CARD_WIDTH],
            ['text' => '16 BESAR', 'x' => 500, 'w' => self::CARD_WIDTH],
            ['text' => 'PEREMPAT FINAL', 'x' => 738, 'w' => self::CARD_WIDTH],
            ['text' => 'SEMIFINAL', 'x' => 976, 'w' => self::CARD_WIDTH],
            ['text' => 'FINAL & JUARA 3', 'x' => 1228, 'w' => self::CENTER_CARD_WIDTH],
            ['text' => 'SEMIFINAL', 'x' => 1504, 'w' => self::CARD_WIDTH],
            ['text' => 'PEREMPAT FINAL', 'x' => 1742, 'w' => self::CARD_WIDTH],
            ['text' => '16 BESAR', 'x' => 1980, 'w' => self::CARD_WIDTH],
            ['text' => '32 BESAR', 'x' => 2218, 'w' => self::CARD_WIDTH],
            ['text' => 'LAGA AWAL', 'x' => 2456, 'w' => self::CARD_WIDTH],
        ];

        $canvas = [
            'width' => self::CANVAS_WIDTH,
            'height' => self::CANVAS_HEIGHT,
        ];

        $summary = [
            'total' => count($cards),
            'completed' => $completedCount,
            'live' => $liveCount,
            'teams' => $teamNames->count() ?: 36,
        ];

        return compact('cards', 'wires', 'edges', 'matchesMeta', 'labels', 'podium', 'canvas', 'summary');
    }
}
