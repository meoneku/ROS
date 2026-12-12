<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MenuItem extends Model
{
    protected $fillable = [
        'menu_category_id',
        'name',
        'slug',
        'description',
        'base_price',
        'image_path',
        'prep_time_minutes',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'integer',
            'prep_time_minutes' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MenuItem $item): void {
            if (blank($item->slug)) {
                $item->slug = Str::slug($item->name).'-'.strtolower(Str::random(4));
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MenuCategory::class, 'menu_category_id');
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(Branch::class, 'branch_menu_items')
            ->withPivot(['is_available', 'price_override'])
            ->withTimestamps();
    }

    public function branchSettings(): HasMany
    {
        return $this->hasMany(BranchMenuItem::class);
    }

    public function settingForBranch(Branch $branch): ?BranchMenuItem
    {
        if ($this->relationLoaded('branchSettings')) {
            return $this->branchSettings->firstWhere('branch_id', $branch->id);
        }

        return $this->branchSettings()->where('branch_id', $branch->id)->first();
    }

    public function effectivePriceForBranch(Branch $branch): int
    {
        $pivot = $this->settingForBranch($branch);

        if ($pivot && $pivot->price_override !== null) {
            return (int) $pivot->price_override;
        }

        return (int) $this->base_price;
    }

    public function isAvailableForBranch(Branch $branch): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $pivot = $this->settingForBranch($branch);

        return $pivot ? (bool) $pivot->is_available : true;
    }

    public function imageUrl(): ?string
    {
        if (blank($this->image_path)) {
            return null;
        }

        return asset('storage/'.ltrim((string) $this->image_path, '/'));
    }
}
