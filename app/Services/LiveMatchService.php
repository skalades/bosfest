<?php

namespace App\Services;

use App\Enums\MatchEventType;
use App\Enums\MatchStage;
use App\Enums\MatchStatus;
use App\Livewire\PublicPortal\LiveScoreboard;
use App\Models\GameMatch;
use App\Models\MatchEvent;
use App\Models\MatchWinnerHistory;
use App\Models\TeamPlayer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LiveMatchService
{
    public function __construct(
        protected BracketService $bracket,
        protected SuspensionService $suspension,
        protected AuditService $audit
    ) {}

    public function start(GameMatch $match, ?User $actor = null): GameMatch
    {
        $updated = DB::transaction(function () use ($match, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $this->ensureUnlocked($locked);

            if (! $locked->home_team_id || ! $locked->away_team_id) {
                throw ValidationException::withMessages(['match' => 'Kedua tim harus ditentukan sebelum memulai pertandingan.']);
            }

            if ($locked->started_at || $locked->status === MatchStatus::FINISHED) {
                throw ValidationException::withMessages(['match' => 'Pertandingan sudah dimulai atau selesai.']);
            }

            $now = now();
            $locked->update([
                'started_at' => $now,
                'dsp_locked_at' => $locked->dsp_locked_at ?? $now,
                'timer_resumed_at' => $now,
                'elapsed_seconds' => 0,
                'status' => MatchStatus::LIVE,
                'stage' => MatchStage::FIRST_HALF,
            ]);

            $this->audit->log("Memulai pertandingan Match #{$locked->match_number}", $actor, $locked->tournament, $locked);

            return $locked->fresh();
        });

        LiveScoreboard::clearCache($updated->tournament_id);

        return $updated;
    }

    public function pause(GameMatch $match, ?User $actor = null): GameMatch
    {
        $updated = DB::transaction(function () use ($match, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $this->ensureUnlocked($locked);

            if ($locked->status !== MatchStatus::LIVE) {
                throw ValidationException::withMessages(['match' => 'Hanya pertandingan yang sedang LIVE yang dapat dijeda.']);
            }

            $locked->update([
                'elapsed_seconds' => $locked->currentElapsedSeconds(),
                'timer_resumed_at' => null,
                'status' => MatchStatus::PAUSED,
            ]);

            $this->audit->log("Menjeda pertandingan Match #{$locked->match_number}", $actor, $locked->tournament, $locked);

            return $locked->fresh();
        });

        LiveScoreboard::clearCache($updated->tournament_id);

        return $updated;
    }

    public function resume(GameMatch $match, ?User $actor = null): GameMatch
    {
        $updated = DB::transaction(function () use ($match, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $this->ensureUnlocked($locked);

            if ($locked->status !== MatchStatus::PAUSED || ! $locked->started_at) {
                throw ValidationException::withMessages(['match' => 'Hanya pertandingan berstatus Jeda yang dapat dilanjutkan.']);
            }

            $locked->update([
                'timer_resumed_at' => now(),
                'status' => MatchStatus::LIVE,
            ]);

            $this->audit->log("Melanjutkan pertandingan Match #{$locked->match_number}", $actor, $locked->tournament, $locked);

            return $locked->fresh();
        });

        LiveScoreboard::clearCache($updated->tournament_id);

        return $updated;
    }

    public function finish(GameMatch $match, ?User $actor = null): GameMatch
    {
        $updated = DB::transaction(function () use ($match, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $this->ensureUnlocked($locked);

            if (! $locked->started_at || ! in_array($locked->status, [MatchStatus::LIVE, MatchStatus::PAUSED], true)) {
                throw ValidationException::withMessages(['match' => 'Pertandingan harus sedang berlangsung atau dijeda sebelum diselesaikan.']);
            }

            $locked->update([
                'elapsed_seconds' => $locked->currentElapsedSeconds(),
                'timer_resumed_at' => null,
                'status' => MatchStatus::FINISHED,
            ]);

            $this->audit->log("Menyelesaikan pertandingan Match #{$locked->match_number}", $actor, $locked->tournament, $locked);

            return $locked->fresh();
        });

        LiveScoreboard::clearCache($updated->tournament_id);

        return $updated;
    }

    public function reset(GameMatch $match, ?User $actor = null): GameMatch
    {
        $updated = DB::transaction(function () use ($match, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->with('tournament')->firstOrFail();
            $this->ensureUnlocked($locked);

            $snapshot = [
                'home_score' => (int) $locked->home_score,
                'away_score' => (int) $locked->away_score,
                'pen_home' => (int) $locked->pen_home,
                'pen_away' => (int) $locked->pen_away,
                'status' => $locked->status->value,
                'stage' => $locked->stage->value,
                'was_approved' => (bool) $locked->is_approved,
                'events_deleted' => $locked->events()->count(),
            ];

            $locked->events()->delete();

            $locked->update([
                'home_score' => 0,
                'away_score' => 0,
                'pen_home' => 0,
                'pen_away' => 0,
                'status' => $locked->scheduled_date ? MatchStatus::SCHEDULED : MatchStatus::UNSCHEDULED,
                'stage' => MatchStage::NOT_STARTED,
                'started_at' => null,
                'timer_resumed_at' => null,
                'elapsed_seconds' => 0,
                'dsp_locked_at' => null,
                'is_approved' => false,
                'approved_by' => null,
                'approved_at' => null,
                'winner_team_id' => null,
                'winner_decision' => null,
                'winner_source' => null,
                'winner_updated_at' => null,
                'public_result' => false,
            ]);

            $this->bracket->propagateFrom($locked);

            $this->audit->log(
                "Mereset pertandingan Match #{$locked->match_number}",
                $actor,
                $locked->tournament,
                $locked,
                $snapshot
            );

            return $locked->fresh();
        });

        LiveScoreboard::clearCache($updated->tournament_id);

        return $updated;
    }

    public function setStage(GameMatch $match, MatchStage $stage, ?User $actor = null): GameMatch
    {
        $updated = DB::transaction(function () use ($match, $stage, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $this->ensureUnlocked($locked);

            if (! $locked->started_at || $locked->is_approved) {
                throw ValidationException::withMessages(['match' => 'Babak hanya dapat diubah setelah pertandingan dimulai dan sebelum disahkan.']);
            }

            $locked->update(['stage' => $stage]);

            $this->audit->log("Mengubah babak Match #{$locked->match_number} ke {$stage->label()}", $actor, $locked->tournament, $locked);

            return $locked->fresh();
        });

        LiveScoreboard::clearCache($updated->tournament_id);

        return $updated;
    }

    public function correctScore(GameMatch $match, int $homeScore, int $awayScore, ?User $actor = null): GameMatch
    {
        $updated = DB::transaction(function () use ($match, $homeScore, $awayScore, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $this->ensureUnlocked($locked);

            $locked->update([
                'home_score' => max(0, $homeScore),
                'away_score' => max(0, $awayScore),
                'is_approved' => false,
                'approved_by' => null,
                'approved_at' => null,
                'winner_decision' => null,
                'winner_team_id' => null,
            ]);

            $this->bracket->propagateFrom($locked);
            $this->audit->log(
                "Koreksi skor Match #{$locked->match_number} menjadi {$homeScore}-{$awayScore}",
                $actor,
                $locked->tournament,
                $locked
            );

            return $locked->fresh();
        });

        LiveScoreboard::clearCache($updated->tournament_id);

        return $updated;
    }

    public function approve(GameMatch $match, ?User $actor = null): GameMatch
    {
        $updated = DB::transaction(function () use ($match, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $this->ensureUnlocked($locked);

            if ($locked->status !== MatchStatus::FINISHED) {
                throw ValidationException::withMessages(['match' => 'Selesaikan pertandingan sebelum pengesahan.']);
            }

            if ($locked->home_score === $locked->away_score && $locked->pen_home === $locked->pen_away) {
                throw ValidationException::withMessages(['match' => 'Skor imbang. Tentukan pemenang melalui adu penalti atau skor akhir.']);
            }

            $locked->update([
                'is_approved' => true,
                'approved_by' => $actor?->id,
                'approved_at' => now(),
                'winner_decision' => null,
                'winner_source' => 'Skor Otomatis',
                'winner_updated_at' => now(),
                'public_result' => true,
            ]);

            $this->bracket->propagateFrom($locked);
            $this->audit->log("Mengesahkan hasil resmi Match #{$locked->match_number}", $actor, $locked->tournament, $locked);

            return $locked->fresh();
        });

        LiveScoreboard::clearCache($updated->tournament_id);

        return $updated;
    }

    public function toggleLock(GameMatch $match, ?User $actor = null): GameMatch
    {
        return DB::transaction(function () use ($match, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();

            if (! $locked->is_locked && ! $locked->is_approved) {
                throw ValidationException::withMessages(['match' => 'Sahkan hasil terlebih dahulu sebelum mengunci laporan.']);
            }

            $nextLock = ! $locked->is_locked;
            $locked->update(['is_locked' => $nextLock]);

            $this->audit->log(
                ($nextLock ? 'Mengunci' : 'Membuka kunci')." laporan Match #{$locked->match_number}",
                $actor,
                $locked->tournament,
                $locked
            );

            return $locked->fresh();
        });
    }

    public function saveDsp(GameMatch $match, string $note, ?User $actor = null): GameMatch
    {
        return DB::transaction(function () use ($match, $note, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();

            if ($locked->started_at || $locked->dsp_locked_at) {
                throw ValidationException::withMessages(['dsp' => 'DSP sudah terkunci sejak pertandingan dimulai.']);
            }

            $locked->update(['dsp_note' => $note]);
            $this->audit->log("Menyimpan DSP Match #{$locked->match_number}", $actor, $locked->tournament, $locked);

            return $locked->fresh();
        });
    }

    public function recordEvent(
        GameMatch $match,
        string $side,
        MatchEventType $type,
        ?int $playerId = null,
        ?int $secondaryPlayerId = null,
        ?string $extraNote = null,
        ?User $actor = null
    ): MatchEvent {
        if (! in_array($side, ['home', 'away'], true)) {
            throw ValidationException::withMessages(['side' => 'Sisi tim tidak valid.']);
        }

        $event = DB::transaction(function () use ($match, $side, $type, $playerId, $secondaryPlayerId, $extraNote, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $this->ensureUnlocked($locked);

            if (! $locked->started_at) {
                throw ValidationException::withMessages(['event' => 'Mulai pertandingan terlebih dahulu sebelum mencatat kejadian.']);
            }

            if ($locked->is_approved || $locked->status === MatchStatus::FINISHED) {
                throw ValidationException::withMessages(['event' => 'Pertandingan sudah selesai atau disahkan. Gunakan koreksi skor bila diperlukan.']);
            }

            $teamId = $side === 'home' ? $locked->home_team_id : $locked->away_team_id;
            if (! $teamId) {
                throw ValidationException::withMessages(['event' => 'Tim pada sisi tersebut belum ditentukan.']);
            }

            $player = $playerId ? TeamPlayer::where('team_id', $teamId)->find($playerId) : null;
            $secondary = $secondaryPlayerId ? TeamPlayer::where('team_id', $teamId)->find($secondaryPlayerId) : null;
            $minute = intdiv($locked->currentElapsedSeconds(), 60);

            $event = MatchEvent::create([
                'match_id' => $locked->id,
                'side' => $side,
                'team_id' => $teamId,
                'event_type' => $type,
                'player_id' => $player?->id,
                'player_name' => $player?->full_name ?: null,
                'secondary_player_id' => $type === MatchEventType::SUBSTITUTION ? $secondary?->id : null,
                'secondary_player_name' => $type === MatchEventType::SUBSTITUTION ? ($secondary?->full_name ?: null) : null,
                'minute' => $minute,
                'extra_note' => $extraNote ?: null,
                'recorded_by' => $actor?->id,
            ]);

            if ($type === MatchEventType::GOAL) {
                $locked->increment($side === 'home' ? 'home_score' : 'away_score');
            } elseif ($type === MatchEventType::PENALTY_SCORED) {
                $locked->increment($side === 'home' ? 'pen_home' : 'pen_away');
            } elseif (in_array($type, [MatchEventType::YELLOW_CARD, MatchEventType::RED_CARD], true) && $player) {
                $eval = $this->suspension->evaluatePlayer($player, $locked->tournament, $locked);
                if ($eval['warning']) {
                    $event->update(['extra_note' => $eval['warning']]);
                }
            }

            $playerLabel = $player?->full_name ? " · {$player->full_name}" : '';
            $this->audit->log(
                "{$type->label()}{$playerLabel} · Match #{$locked->match_number} ({$minute}′)",
                $actor,
                $locked->tournament,
                $locked
            );

            return $event->fresh();
        });

        LiveScoreboard::clearCache($match->tournament_id);

        return $event;
    }

    public function undoEvent(GameMatch $match, int $eventId, ?User $actor = null): void
    {
        DB::transaction(function () use ($match, $eventId, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->firstOrFail();
            $this->ensureUnlocked($locked);

            if ($locked->is_approved) {
                throw ValidationException::withMessages(['event' => 'Kejadian pada laga yang sudah disahkan tidak dapat dibatalkan langsung.']);
            }

            $event = MatchEvent::where('match_id', $locked->id)->find($eventId);
            if (! $event) {
                throw ValidationException::withMessages(['event' => 'Kejadian tidak ditemukan pada pertandingan ini.']);
            }

            if ($event->event_type === MatchEventType::GOAL) {
                $col = $event->side === 'home' ? 'home_score' : 'away_score';
                $locked->update([$col => max(0, (int) $locked->{$col} - 1)]);
            } elseif ($event->event_type === MatchEventType::PENALTY_SCORED) {
                $col = $event->side === 'home' ? 'pen_home' : 'pen_away';
                $locked->update([$col => max(0, (int) $locked->{$col} - 1)]);
            }

            $summary = "{$event->event_type->label()} ({$event->minute}′".($event->player_name ? " · {$event->player_name}" : '').')';
            $event->delete();

            $this->audit->log(
                "Membatalkan kejadian {$summary} · Match #{$locked->match_number}",
                $actor,
                $locked->tournament,
                $locked
            );
        });

        LiveScoreboard::clearCache($match->tournament_id);
    }

    /**
     * Manual override / winner decision modal (supports home, away, penalty, postponed, none).
     *
     * @param  array{choice: string, pen_home?: ?int, pen_away?: ?int, actor_name: string, reason: string}  $payload
     */
    public function overrideWinner(GameMatch $match, array $payload, User $actor): GameMatch
    {
        $updated = DB::transaction(function () use ($match, $payload, $actor) {
            $locked = GameMatch::whereKey($match->id)->lockForUpdate()->with(['homeTeam', 'awayTeam', 'tournament'])->firstOrFail();
            $this->ensureUnlocked($locked);

            $choice = $payload['choice'];
            $side = $choice;

            if (in_array($choice, ['home', 'away', 'penalty'], true) && (! $locked->home_team_id || ! $locked->away_team_id)) {
                throw ValidationException::withMessages(['choice' => 'Kedua tim harus tersedia sebelum menetapkan pemenang.']);
            }

            $penHome = isset($payload['pen_home']) ? (int) $payload['pen_home'] : null;
            $penAway = isset($payload['pen_away']) ? (int) $payload['pen_away'] : null;

            if ($choice === 'penalty') {
                if ($penHome === null || $penAway === null || $penHome < 0 || $penAway < 0 || $penHome === $penAway) {
                    throw ValidationException::withMessages(['pen_home' => 'Isi skor penalti yang berbeda untuk Home dan Away.']);
                }
                $side = $penHome > $penAway ? 'home' : 'away';
            }

            $source = $actor->hasRole('operator_live_match') && ! $actor->hasRole('super_admin')
                ? 'Manual Operator'
                : 'Override Admin';

            $label = match ($choice) {
                'postponed' => 'Pertandingan Ditunda',
                'none' => 'Tidak Ada Pemenang',
                default => ($side === 'home' ? $locked->teamDisplayName('home') : $locked->teamDisplayName('away'))
                    .($choice === 'penalty' ? " (penalti {$penHome}–{$penAway})" : ''),
            };

            $update = [
                'winner_decision' => in_array($side, ['home', 'away'], true) ? $side : $choice,
                'is_approved' => in_array($side, ['home', 'away'], true),
                'approved_by' => in_array($side, ['home', 'away'], true) ? $actor->id : null,
                'approved_at' => in_array($side, ['home', 'away'], true) ? now() : null,
                'winner_source' => $source,
                'winner_updated_at' => now(),
            ];

            if ($choice === 'penalty') {
                $update['pen_home'] = $penHome;
                $update['pen_away'] = $penAway;
                $update['stage'] = MatchStage::PENALTIES;
            }

            if ($choice === 'postponed') {
                $update['status'] = MatchStatus::POSTPONED;
            } elseif (in_array($side, ['home', 'away'], true)) {
                $update['status'] = MatchStatus::FINISHED;
                $update['public_result'] = true;
            }

            $locked->update($update);

            MatchWinnerHistory::create([
                'match_id' => $locked->id,
                'user_id' => $actor->id,
                'actor_name' => $payload['actor_name'],
                'source' => $source,
                'decision_label' => $label,
                'reason' => $payload['reason'],
            ]);

            $this->bracket->propagateFrom($locked);

            $this->audit->log(
                "Keputusan pemenang Match #{$locked->match_number}: {$label} ({$source})",
                $actor,
                $locked->tournament,
                $locked,
                ['actor_name' => $payload['actor_name'], 'reason' => $payload['reason']]
            );

            return $locked->fresh();
        });

        LiveScoreboard::clearCache($updated->tournament_id);

        return $updated;
    }

    public function updatePublication(GameMatch $match, bool $publicSchedule, bool $publicResult, ?User $actor = null): GameMatch
    {
        if ($publicResult && ! $match->is_approved) {
            throw ValidationException::withMessages([
                'public_result' => 'Hasil pertandingan harus disahkan sebelum dipublikasikan.',
            ]);
        }

        $match->update([
            'public_schedule' => $publicSchedule,
            'public_result' => $publicResult,
        ]);

        $this->audit->log(
            "Mengubah status publikasi Match #{$match->match_number}",
            $actor,
            $match->tournament,
            $match,
            ['public_schedule' => $publicSchedule, 'public_result' => $publicResult]
        );

        LiveScoreboard::clearCache($match->tournament_id);

        return $match->fresh();
    }

    protected function ensureUnlocked(GameMatch $match): void
    {
        if ($match->is_locked) {
            throw ValidationException::withMessages(['match' => 'Laporan pertandingan telah dikunci.']);
        }
    }
}
