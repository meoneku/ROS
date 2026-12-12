<?php

namespace App\Enums;

enum TableSessionStatus: string
{
    case PendingVerification = 'pending_verification';
    case Active = 'active';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::PendingVerification => 'Menunggu Verifikasi',
            self::Active => 'Aktif Terverifikasi',
            self::Closed => 'Selesai / Lunas',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::PendingVerification => 'warn',
            self::Active => 'accent',
            self::Closed => 'neutral',
        };
    }
}
