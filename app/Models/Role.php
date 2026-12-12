<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Role extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'branch_id',
        'is_super_admin',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'is_super_admin' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Role $role): void {
            if (blank($role->slug)) {
                $base = Str::slug($role->name) ?: 'role';
                $slug = $base;
                $suffix = 2;
                while (static::query()->where('slug', $slug)->exists()) {
                    $slug = $base.'-'.$suffix++;
                }
                $role->slug = $slug;
            }
        });
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function syncPermissionsByIds(array $permissionIds): void
    {
        $this->permissions()->sync(array_values(array_unique(array_map('intval', $permissionIds))));
    }
}
