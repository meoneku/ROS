<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Branch extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'code',
        'address',
        'phone',
        'open_time',
        'close_time',
        'is_active',
        'is_open_override',
        'auto_approve_max_amount',
        'auto_approve_max_qty',
        'brand_name_override',
        'tagline_override',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_open_override' => 'boolean',
            'auto_approve_max_amount' => 'integer',
            'auto_approve_max_qty' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Branch $branch): void {
            if (blank($branch->slug)) {
                $branch->slug = Str::slug($branch->name);
            }
            $branch->code = strtoupper($branch->code);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function diningTables(): HasMany
    {
        return $this->hasMany(DiningTable::class)->orderBy('number');
    }

    public function tableSessions(): HasMany
    {
        return $this->hasMany(TableSession::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function menuItems(): BelongsToMany
    {
        return $this->belongsToMany(MenuItem::class, 'branch_menu_items')
            ->withPivot(['is_available', 'price_override'])
            ->withTimestamps();
    }

    public function isCurrentlyOpen(?CarbonImmutable $now = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->is_open_override !== null) {
            return $this->is_open_override;
        }

        $now ??= CarbonImmutable::now(config('app.timezone'));
        $currentTime = $now->format('H:i:s');
        $open = substr((string) $this->open_time, 0, 8);
        $close = substr((string) $this->close_time, 0, 8);

        if ($open <= $close) {
            return $currentTime >= $open && $currentTime <= $close;
        }

        // Overnight operating window (e.g. 16:00 -> 02:00)
        return $currentTime >= $open || $currentTime <= $close;
    }

    public function displayName(BrandSetting $brand): string
    {
        return filled($this->brand_name_override) ? (string) $this->brand_name_override : $brand->name;
    }

    public function displayTagline(BrandSetting $brand): ?string
    {
        return filled($this->tagline_override) ? $this->tagline_override : $brand->tagline;
    }
}
