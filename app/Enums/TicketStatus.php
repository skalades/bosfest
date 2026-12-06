<?php

namespace App\Enums;

enum TicketStatus: string
{
    case AWAITING_PAYMENT = 'awaiting_payment';
    case AWAITING_VERIFICATION = 'awaiting_verification';
    case VERIFIED = 'verified';
    case READY_FOR_PICKUP = 'ready_for_pickup';
    case PICKED_UP = 'picked_up';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::AWAITING_PAYMENT => 'Menunggu pembayaran',
            self::AWAITING_VERIFICATION => 'Menunggu verifikasi',
            self::VERIFIED => 'Terverifikasi',
            self::READY_FOR_PICKUP => 'Siap diambil',
            self::PICKED_UP => 'Sudah diambil',
            self::CANCELLED => 'Dibatalkan',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::AWAITING_PAYMENT, self::AWAITING_VERIFICATION => 'warning',
            self::VERIFIED, self::READY_FOR_PICKUP => 'info',
            self::PICKED_UP => 'success',
            self::CANCELLED => 'danger',
        };
    }
}
