<?php

namespace App\Models;

use App\Enums\TableSessionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class DiningTable extends Model
{
    protected $fillable = [
        'branch_id',
        'number',
        'label',
        'capacity',
        'qr_token',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (DiningTable $table): void {
            if (blank($table->qr_token)) {
                $table->qr_token = static::generateUniqueToken();
            }
        });
    }

    public static function generateUniqueToken(): string
    {
        do {
            $token = strtolower(Str::random(16));
        } while (static::query()->where('qr_token', $token)->exists());

        return $token;
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TableSession::class);
    }

    public function activeSession(): HasOne
    {
        return $this->hasOne(TableSession::class)
            ->whereIn('status', [
                TableSessionStatus::PendingVerification->value,
                TableSessionStatus::Active->value,
            ])
            ->latestOfMany('id');
    }

    public function regenerateQrToken(): void
    {
        $this->update([
            'qr_token' => static::generateUniqueToken(),
        ]);
    }

    public function qrUrl(): string
    {
        $this->loadMissing('branch');

        return route('guest.table.menu', [
            'branch' => $this->branch->slug,
            'qrToken' => $this->qr_token,
        ]);
    }
}
