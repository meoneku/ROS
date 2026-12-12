<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\TableSessionStatus;
use App\Models\DiningTable;
use App\Models\TableSession;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

class TableSessionService
{
    public const DEVICE_COOKIE_NAME = 'ros_device_token';

    public function resolveDeviceHash(Request $request): array
    {
        $rawToken = (string) $request->cookie(self::DEVICE_COOKIE_NAME, '');
        $isNew = false;

        if ($rawToken === '' || strlen($rawToken) < 24) {
            $rawToken = Str::random(40);
            $isNew = true;
        }

        return [
            'rawToken' => $rawToken,
            'hash' => $this->hashToken($rawToken),
            'isNew' => $isNew,
        ];
    }

    public function hashToken(string $rawToken): string
    {
        return hash_hmac('sha256', $rawToken, (string) config('app.key'));
    }

    public function makeDeviceCookie(string $rawToken): Cookie
    {
        return cookie(
            name: self::DEVICE_COOKIE_NAME,
            value: $rawToken,
            minutes: 60 * 12,
            path: '/',
            domain: null,
            secure: false,
            httpOnly: true,
            raw: false,
            sameSite: 'lax',
        );
    }

    public function findOpenSession(DiningTable $table): ?TableSession
    {
        return TableSession::query()
            ->where('dining_table_id', $table->id)
            ->whereIn('status', [
                TableSessionStatus::PendingVerification->value,
                TableSessionStatus::Active->value,
            ])
            ->latest('id')
            ->first();
    }

    public function isDeviceVerifiedForSession(?TableSession $session, string $deviceHash): bool
    {
        if (! $session || $session->status !== TableSessionStatus::Active) {
            return false;
        }

        if (blank($session->verified_device_hash)) {
            return false;
        }

        return hash_equals($session->verified_device_hash, $deviceHash);
    }

    public function closeSession(
        TableSession $session,
        User $staff,
        PaymentMethod $method,
        int $paidAmount,
    ): TableSession {
        $session->loadMissing('orders');
        $totalBill = $session->totalBill();
        $isCash = $method === PaymentMethod::Cash;
        $netPaid = ($isCash && $totalBill > 0) ? $totalBill : $paidAmount;

        $session->update([
            'status' => TableSessionStatus::Closed,
            'payment_method' => $method,
            'paid_amount' => $netPaid,
            'cash_received' => $isCash ? $paidAmount : null,
            'change_amount' => $isCash ? max(0, $paidAmount - $totalBill) : null,
            'verified_device_hash' => null,
            'closed_at' => now(),
            'closed_by' => $staff->id,
        ]);

        return $session->fresh();
    }
}
