<?php

namespace App\Models;

use App\Enums\MatchPhase;
use App\Enums\MatchStage;
use App\Enums\MatchStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameMatch extends Model
{
    use HasFactory;

    protected $table = 'matches';

    protected $fillable = [
        'tournament_id',
        'match_number',
        'phase',
        'home_source_type',
        'home_source_ref',
        'away_source_type',
        'away_source_ref',
        'home_team_id',
        'away_team_id',
        'scheduled_date',
        'start_time',
        'end_time',
        'venue',
        'timezone',
        'home_score',
        'away_score',
        'pen_home',
        'pen_away',
        'status',
        'stage',
        'started_at',
        'timer_resumed_at',
        'elapsed_seconds',
        'dsp_note',
        'dsp_locked_at',
        'is_approved',
        'approved_by',
        'approved_at',
        'is_locked',
        'winner_team_id',
        'winner_decision',
        'winner_source',
        'winner_updated_at',
        'public_schedule',
        'public_result',
    ];

    protected function casts(): array
    {
        return [
            'phase' => MatchPhase::class,
            'status' => MatchStatus::class,
            'stage' => MatchStage::class,
            'scheduled_date' => 'date',
            'started_at' => 'datetime',
            'timer_resumed_at' => 'datetime',
            'dsp_locked_at' => 'datetime',
            'approved_at' => 'datetime',
            'winner_updated_at' => 'datetime',
            'is_approved' => 'boolean',
            'is_locked' => 'boolean',
            'public_schedule' => 'boolean',
            'public_result' => 'boolean',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function winnerTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'winner_team_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function operators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'match_operators', 'match_id', 'user_id')
            ->withTimestamps();
    }

    public function events(): HasMany
    {
        return $this->hasMany(MatchEvent::class, 'match_id')->orderBy('id');
    }

    public function winnerHistories(): HasMany
    {
        return $this->hasMany(MatchWinnerHistory::class, 'match_id')->latest();
    }

    public function ticketBookings(): HasMany
    {
        return $this->hasMany(TicketBooking::class, 'match_id');
    }

    public function currentElapsedSeconds(): int
    {
        $base = (int) $this->elapsed_seconds;

        if ($this->status === MatchStatus::LIVE && $this->timer_resumed_at) {
            return $base + max(0, (int) $this->timer_resumed_at->diffInSeconds(now()));
        }

        return $base;
    }

    public function formattedTimer(): string
    {
        $seconds = $this->currentElapsedSeconds();

        return sprintf('%02d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    public function timezoneLabel(): string
    {
        return match ($this->timezone) {
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => 'WIB',
        };
    }

    public function sourceLabel(string $side): string
    {
        $type = $side === 'home' ? $this->home_source_type : $this->away_source_type;
        $ref = $side === 'home' ? $this->home_source_ref : $this->away_source_ref;

        return match ($type) {
            'slot' => 'Posisi '.$ref,
            'loser' => 'Kalah Match '.$ref,
            default => 'Pemenang Match '.$ref,
        };
    }

    public function teamDisplayName(string $side): string
    {
        $team = $side === 'home' ? $this->homeTeam : $this->awayTeam;

        return $team?->name ?: $this->sourceLabel($side);
    }

    public function hasPlayed(): bool
    {
        return (bool) ($this->started_at || $this->is_approved || $this->status === MatchStatus::FINISHED || $this->status === MatchStatus::LIVE || $this->status === MatchStatus::PAUSED);
    }

    public function hasResettableState(): bool
    {
        $eventsCount = $this->events_count ?? ($this->relationLoaded('events') ? $this->events->count() : null);

        return (bool) (
            $this->started_at !== null
            || $this->timer_resumed_at !== null
            || $this->elapsed_seconds > 0
            || $this->home_score > 0
            || $this->away_score > 0
            || $this->pen_home > 0
            || $this->pen_away > 0
            || $this->is_approved
            || $this->winner_team_id !== null
            || $this->winner_decision !== null
            || $this->winner_source !== null
            || $this->dsp_locked_at !== null
            || $this->public_result
            || $this->stage !== MatchStage::NOT_STARTED
            || in_array($this->status, [MatchStatus::LIVE, MatchStatus::PAUSED, MatchStatus::FINISHED, MatchStatus::POSTPONED], true)
            || ($eventsCount !== null ? $eventsCount > 0 : $this->events()->exists())
        );
    }

    public function statusLabel(): string
    {
        return $this->is_approved ? 'Disahkan' : $this->status->label();
    }

    public function statusVariant(): string
    {
        return $this->is_approved ? 'success' : $this->status->badgeVariant();
    }

    public function isByeRound32(): bool
    {
        return $this->phase === MatchPhase::ROUND_OF_32
            && ($this->home_source_type === 'slot' || $this->away_source_type === 'slot');
    }
}
