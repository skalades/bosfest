<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function assignedMatches(): BelongsToMany
    {
        return $this->belongsToMany(GameMatch::class, 'match_operators', 'user_id', 'match_id')
            ->withTimestamps();
    }

    public function primaryRoleEnum(): ?UserRole
    {
        $roleName = $this->getRoleNames()->first();

        return $roleName ? UserRole::tryFrom($roleName) : null;
    }

    public function primaryRoleLabel(): string
    {
        return $this->primaryRoleEnum()?->label() ?? 'Panitia';
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = collect($parts)->take(2)->map(fn (string $p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

        return $initials !== '' ? $initials : 'PA';
    }

    public function isAssignedToMatch(GameMatch $match): bool
    {
        if (! $this->hasRole(UserRole::OPERATOR_LIVE_MATCH->value) || $this->hasRole(UserRole::SUPER_ADMIN->value)) {
            return true;
        }

        return $this->assignedMatches()->where('matches.id', $match->id)->exists();
    }
}
