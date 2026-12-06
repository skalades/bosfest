<?php

namespace App\Enums;

enum MatchStage: string
{
    case NOT_STARTED = 'not_started';
    case FIRST_HALF = 'first_half';
    case HALF_TIME = 'half_time';
    case SECOND_HALF = 'second_half';
    case EXTRA_TIME = 'extra_time';
    case PENALTIES = 'penalties';

    public function label(): string
    {
        return match ($this) {
            self::NOT_STARTED => 'Belum mulai',
            self::FIRST_HALF => 'Babak Pertama',
            self::HALF_TIME => 'Istirahat',
            self::SECOND_HALF => 'Babak Kedua',
            self::EXTRA_TIME => 'Extra Time',
            self::PENALTIES => 'Adu Penalti',
        };
    }
}
