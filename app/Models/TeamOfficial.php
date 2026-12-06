<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamOfficial extends Model
{
    use HasFactory;

    protected $fillable = [
        'team_id',
        'order_no',
        'role',
        'full_name',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'manager' => 'Manager',
            'head_coach' => 'Head Coach',
            default => 'Official',
        };
    }
}
