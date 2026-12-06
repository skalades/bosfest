<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case ADMIN = 'admin';
    case MATCH_COMMISSIONER = 'match_commissioner';
    case OPERATOR_LIVE_MATCH = 'operator_live_match';

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'Super Admin',
            self::ADMIN => 'Admin',
            self::MATCH_COMMISSIONER => 'Match Commissioner',
            self::OPERATOR_LIVE_MATCH => 'Operator Live Match',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
