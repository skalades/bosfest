<?php

namespace App\Enums;

enum MatchEventType: string
{
    case GOAL = 'goal';
    case YELLOW_CARD = 'yellow';
    case RED_CARD = 'red';
    case SUBSTITUTION = 'sub';
    case FOUL = 'foul';
    case TIMEOUT = 'timeout';
    case PENALTY_SCORED = 'penalty';
    case REFEREE_NOTE = 'note';

    public function label(): string
    {
        return match ($this) {
            self::GOAL => 'Gol',
            self::YELLOW_CARD => 'Kartu kuning',
            self::RED_CARD => 'Kartu merah',
            self::SUBSTITUTION => 'Pergantian',
            self::FOUL => 'Pelanggaran',
            self::TIMEOUT => 'Time-out',
            self::PENALTY_SCORED => 'Penalti masuk',
            self::REFEREE_NOTE => 'Catatan wasit',
        };
    }
}
