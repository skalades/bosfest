<?php

namespace App\Enums;

enum MatchStatus: string
{
    case UNSCHEDULED = 'unscheduled';
    case SCHEDULED = 'scheduled';
    case LIVE = 'live';
    case PAUSED = 'paused';
    case FINISHED = 'finished';
    case POSTPONED = 'postponed';

    public function label(): string
    {
        return match ($this) {
            self::UNSCHEDULED => 'Belum dijadwalkan',
            self::SCHEDULED => 'Terjadwal',
            self::LIVE => 'Live',
            self::PAUSED => 'Jeda',
            self::FINISHED => 'Selesai',
            self::POSTPONED => 'Ditunda',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::LIVE => 'danger',
            self::PAUSED, self::POSTPONED, self::FINISHED => 'warning',
            self::SCHEDULED => 'info',
            self::UNSCHEDULED => 'neutral',
        };
    }
}
