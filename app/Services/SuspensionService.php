<?php

namespace App\Services;

use App\Enums\MatchEventType;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\MatchEvent;
use App\Models\TeamPlayer;
use App\Models\Tournament;
use Illuminate\Support\Collection;

class SuspensionService
{
    /**
     * Batch-evaluate card totals & match-aware suspension status for multiple players in minimal SQL queries.
     *
     * @param  Collection<int, TeamPlayer>  $players
     * @return array<int, array{yellow_cards: int, red_cards: int, is_suspended: bool, warning: ?string}>
     */
    public function evaluatePlayers(Collection $players, Tournament $tournament, ?GameMatch $currentMatch = null): array
    {
        if ($players->isEmpty()) {
            return [];
        }

        $playerIds = $players->pluck('id')->all();
        $teamIds = $players->pluck('team_id')->filter()->unique()->values()->all();

        $yellowLimit = max(1, (int) $tournament->yellow_card_limit);
        $redSuspension = max(1, (int) $tournament->red_card_suspension);

        // Fetch all relevant card events for these players in this tournament in 1 query.
        $cardRows = MatchEvent::query()
            ->join('matches', 'matches.id', '=', 'match_events.match_id')
            ->where('matches.tournament_id', $tournament->id)
            ->whereIn('match_events.player_id', $playerIds)
            ->whereIn('match_events.event_type', [
                MatchEventType::YELLOW_CARD->value,
                MatchEventType::RED_CARD->value,
            ])
            ->when($currentMatch !== null, fn ($q) => $q->where('matches.match_number', '<=', $currentMatch->match_number))
            ->orderBy('matches.match_number')
            ->orderBy('match_events.id')
            ->get([
                'match_events.player_id',
                'match_events.event_type',
                'matches.id as match_id',
                'matches.match_number',
            ])
            ->groupBy('player_id');

        // Fetch completed/approved match numbers per team in 1 query to determine served suspensions.
        $completedTeamMatches = [];
        if ($currentMatch !== null && count($teamIds) > 0) {
            $played = GameMatch::query()
                ->where('tournament_id', $tournament->id)
                ->where('match_number', '<', $currentMatch->match_number)
                ->where(function ($q) {
                    $q->where('is_approved', true)
                        ->orWhere('status', MatchStatus::FINISHED->value);
                })
                ->where(function ($q) use ($teamIds) {
                    $q->whereIn('home_team_id', $teamIds)
                        ->orWhereIn('away_team_id', $teamIds);
                })
                ->orderBy('match_number')
                ->get(['match_number', 'home_team_id', 'away_team_id']);

            foreach ($played as $m) {
                if ($m->home_team_id) {
                    $completedTeamMatches[$m->home_team_id][] = (int) $m->match_number;
                }
                if ($m->away_team_id) {
                    $completedTeamMatches[$m->away_team_id][] = (int) $m->match_number;
                }
            }
        }

        $results = [];

        foreach ($players as $player) {
            $events = $cardRows->get($player->id, collect());
            $yellowEvents = $events->filter(fn ($e) => $e->event_type === MatchEventType::YELLOW_CARD)->values();
            $redEvents = $events->filter(fn ($e) => $e->event_type === MatchEventType::RED_CARD)->values();

            $yellows = $yellowEvents->count();
            $reds = $redEvents->count();
            $teamCompleted = $completedTeamMatches[$player->team_id] ?? [];

            $warning = null;
            $suspended = false;

            if ($reds > 0) {
                $lastRedMatchNumber = (int) $redEvents->last()->match_number;
                $servedAfterRed = $currentMatch !== null
                    ? count(array_filter($teamCompleted, fn (int $n) => $n > $lastRedMatchNumber))
                    : 0;

                if ($currentMatch === null || $lastRedMatchNumber === (int) $currentMatch->match_number || $servedAfterRed < $redSuspension) {
                    $suspended = true;
                    $remaining = max(1, $redSuspension - $servedAfterRed);
                    $warning = "Kartu merah: sanksi {$remaining} pertandingan berikutnya";
                }
            }

            if (! $suspended && $yellows >= $yellowLimit) {
                $thresholdIdx = (intdiv($yellows, $yellowLimit) * $yellowLimit) - 1;
                $triggerYellowMatchNumber = (int) $yellowEvents[$thresholdIdx]->match_number;
                $servedAfterYellow = $currentMatch !== null
                    ? count(array_filter($teamCompleted, fn (int $n) => $n > $triggerYellowMatchNumber))
                    : 0;

                if ($currentMatch === null) {
                    if ($yellows % $yellowLimit === 0) {
                        $suspended = true;
                        $warning = "Akumulasi {$yellows} kartu kuning: sanksi pertandingan berikutnya";
                    }
                } elseif ($triggerYellowMatchNumber === (int) $currentMatch->match_number && ($yellows % $yellowLimit === 0)) {
                    $suspended = true;
                    $warning = "Akumulasi {$yellows} kartu kuning: sanksi pertandingan berikutnya";
                } elseif ($triggerYellowMatchNumber < (int) $currentMatch->match_number && $servedAfterYellow < 1) {
                    $suspended = true;
                    $warning = "Akumulasi {$yellows} kartu kuning: wajib menjalani sanksi laga ini";
                }
            }

            $results[$player->id] = [
                'yellow_cards' => $yellows,
                'red_cards' => $reds,
                'is_suspended' => $suspended,
                'warning' => $warning,
            ];
        }

        return $results;
    }

    /**
     * Calculate card totals & suspension status across the tournament for a single player.
     *
     * @return array{yellow_cards: int, red_cards: int, is_suspended: bool, warning: ?string}
     */
    public function evaluatePlayer(TeamPlayer $player, Tournament $tournament, ?GameMatch $currentMatch = null): array
    {
        return $this->evaluatePlayers(collect([$player]), $tournament, $currentMatch)[$player->id] ?? [
            'yellow_cards' => 0,
            'red_cards' => 0,
            'is_suspended' => false,
            'warning' => null,
        ];
    }
}
