<?php

namespace App\Enums;

enum MatchPhase: string
{
    case PRELIMINARY = 'preliminary';
    case ROUND_OF_32 = 'round_of_32';
    case ROUND_OF_16 = 'round_of_16';
    case QUARTER_FINAL = 'quarter_final';
    case SEMI_FINAL = 'semi_final';
    case THIRD_PLACE = 'third_place';
    case FINAL = 'final';

    public function label(): string
    {
        return match ($this) {
            self::PRELIMINARY => 'Pertandingan awal',
            self::ROUND_OF_32 => '32 besar',
            self::ROUND_OF_16 => '16 besar',
            self::QUARTER_FINAL => 'Perempat final',
            self::SEMI_FINAL => 'Semifinal',
            self::THIRD_PLACE => 'Juara 3',
            self::FINAL => 'Final',
        };
    }

    public static function fromMatchNumber(int $number): self
    {
        return match (true) {
            $number >= 109 && $number <= 112 => self::PRELIMINARY,
            $number >= 113 && $number <= 128 => self::ROUND_OF_32,
            $number >= 129 && $number <= 136 => self::ROUND_OF_16,
            $number >= 137 && $number <= 140 => self::QUARTER_FINAL,
            $number >= 141 && $number <= 142 => self::SEMI_FINAL,
            $number === 143 => self::THIRD_PLACE,
            default => self::FINAL,
        };
    }
}
