<?php

namespace App\Models;

use App\Enums\MatchEventType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'match_id',
        'side',
        'team_id',
        'event_type',
        'player_id',
        'player_name',
        'secondary_player_id',
        'secondary_player_name',
        'minute',
        'extra_note',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => MatchEventType::class,
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'match_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(TeamPlayer::class, 'player_id');
    }

    public function secondaryPlayer(): BelongsTo
    {
        return $this->belongsTo(TeamPlayer::class, 'secondary_player_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
