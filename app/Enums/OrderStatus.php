<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingApproval = 'pending_approval';
    case SentToKitchen = 'sent_to_kitchen';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Served = 'served';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingApproval => 'Menunggu Konfirmasi',
            self::SentToKitchen => 'Masuk Dapur',
            self::Preparing => 'Sedang Dimasak',
            self::Ready => 'Siap Saji',
            self::Served => 'Sudah Disajikan',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::PendingApproval => 'warn',
            self::SentToKitchen => 'info',
            self::Preparing => 'warn',
            self::Ready => 'accent',
            self::Served => 'neutral',
            self::Rejected => 'danger',
            self::Cancelled => 'danger',
        };
    }

    public function isBillable(): bool
    {
        return ! in_array($this, [self::Rejected, self::Cancelled], true);
    }

    public function nextKitchenTransitions(): array
    {
        return match ($this) {
            self::SentToKitchen => [self::Preparing],
            self::Preparing => [self::Ready],
            self::Ready => [self::Served],
            default => [],
        };
    }
}
