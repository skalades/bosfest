<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    public function log(
        string $action,
        ?User $actor = null,
        ?Tournament $tournament = null,
        ?Model $subject = null,
        array $meta = []
    ): AuditLog {
        $actor ??= auth()->user();

        return AuditLog::create([
            'tournament_id' => $tournament?->id ?? Tournament::current()?->id,
            'user_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'Sistem / Publik',
            'role_name' => $actor?->primaryRoleLabel() ?? 'Publik',
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'meta' => $meta ?: null,
            'ip_address' => request()?->ip(),
        ]);
    }

    /**
     * Generate a portable JSON backup snapshot for the committee.
     *
     * @return array<string, mixed>
     */
    public function buildBackupSnapshot(Tournament $tournament): array
    {
        $tournament->load([
            'teams.players',
            'teams.officials',
            'matches.events',
            'matches.winnerHistories',
            'supporterBoard.scores',
            'ticketBookings',
            'newsPosts',
            'galleryPhotos',
        ]);

        return [
            'exported_at' => now()->toIso8601String(),
            'app' => 'BOSFEST Sport Management (Laravel)',
            'tournament' => $tournament->toArray(),
        ];
    }
}
