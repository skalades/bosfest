<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupporterScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'supporter_board_id',
        'sort_order',
        'school_name',
        'attendance',
        'chants',
        'choreography',
        'outfit',
        'mascot',
        'sportsmanship',
        'teachers',
        'total_score',
    ];

    public const CATEGORIES = [
        'attendance' => 'Jumlah Penonton',
        'chants' => 'Yel-yel',
        'choreography' => 'Koreografi',
        'outfit' => 'Outfit',
        'mascot' => 'Maskot',
        'sportsmanship' => 'Sportivitas',
        'teachers' => 'Kehadiran Guru',
    ];

    public function board(): BelongsTo
    {
        return $this->belongsTo(SupporterBoard::class, 'supporter_board_id');
    }

    public function computeTotal(): int
    {
        return (int) $this->attendance
            + (int) $this->chants
            + (int) $this->choreography
            + (int) $this->outfit
            + (int) $this->mascot
            + (int) $this->sportsmanship
            + (int) $this->teachers;
    }
}
