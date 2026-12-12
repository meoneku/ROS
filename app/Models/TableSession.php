<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\TableSessionStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class TableSession extends Model
{
    protected $fillable = [
        'branch_id',
        'dining_table_id',
        'session_code',
        'status',
        'verified_device_hash',
        'guest_name',
        'payment_method',
        'paid_amount',
        'cash_received',
        'change_amount',
        'opened_at',
        'verified_at',
        'verified_by',
        'closed_at',
        'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => TableSessionStatus::class,
            'payment_method' => PaymentMethod::class,
            'paid_amount' => 'integer',
            'cash_received' => 'integer',
            'change_amount' => 'integer',
            'opened_at' => 'datetime',
            'verified_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (TableSession $session): void {
            if (blank($session->session_code)) {
                $session->session_code = 'SES-'.strtoupper(Str::random(8));
            }
            if (blank($session->opened_at)) {
                $session->opened_at = now();
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest('id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function closer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function billableOrders(): Collection
    {
        $orders = $this->relationLoaded('orders')
            ? $this->orders
            : $this->orders()->with('items')->get();

        return $orders->filter(fn (Order $order): bool => $order->status->isBillable())->values();
    }

    public function subtotalBill(): int
    {
        return (int) $this->billableOrders()->sum('subtotal');
    }

    public function taxBill(): int
    {
        return (int) $this->billableOrders()->sum('tax_amount');
    }

    public function serviceChargeBill(): int
    {
        return (int) $this->billableOrders()->sum('service_charge_amount');
    }

    public function totalBill(): int
    {
        return (int) $this->billableOrders()->sum('total_amount');
    }
}
