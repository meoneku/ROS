<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'branch_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    private ?array $resolvedPermissionMap = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function permissionOverrides(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'user_permission')
            ->withPivot('is_granted');
    }

    public function isSuperAdmin(): bool
    {
        $this->loadMissing('role');

        return (bool) ($this->is_active && $this->role?->is_super_admin);
    }

    public function effectiveBranchId(): ?int
    {
        $this->loadMissing('role');

        return $this->branch_id ?? $this->role?->branch_id;
    }

    public function hasGlobalBranchAccess(): bool
    {
        return $this->isSuperAdmin() || $this->effectiveBranchId() === null;
    }

    public function canAccessBranch(Branch $branch): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->hasGlobalBranchAccess()) {
            return true;
        }

        return $this->effectiveBranchId() === $branch->id;
    }

    public function hasPermission(string $key): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        return (bool) ($this->resolvedPermissionMap()[$key] ?? false);
    }

    public function hasAnyPermission(string ...$keys): bool
    {
        foreach ($keys as $key) {
            if ($this->hasPermission($key)) {
                return true;
            }
        }

        return false;
    }

    public function overrideStateFor(int $permissionId): string
    {
        $this->loadMissing('permissionOverrides');
        $override = $this->permissionOverrides->firstWhere('id', $permissionId);
        if (! $override) {
            return 'inherit';
        }

        return (bool) $override->pivot->is_granted ? 'grant' : 'revoke';
    }

    public function clearPermissionCache(): void
    {
        $this->resolvedPermissionMap = null;
        $this->unsetRelation('role');
        $this->unsetRelation('permissionOverrides');
    }

    public function syncPermissionOverrides(array $states): void
    {
        // Per-user overrides support three states: inherit (detach), grant (true), revoke (false).
        $syncPayload = [];
        foreach ($states as $permissionId => $state) {
            if ($state === 'grant') {
                $syncPayload[(int) $permissionId] = ['is_granted' => true];
            } elseif ($state === 'revoke') {
                $syncPayload[(int) $permissionId] = ['is_granted' => false];
            }
        }

        $this->permissionOverrides()->sync($syncPayload);
        $this->clearPermissionCache();
    }

    private function resolvedPermissionMap(): array
    {
        if ($this->resolvedPermissionMap !== null) {
            return $this->resolvedPermissionMap;
        }

        $this->loadMissing(['role.permissions', 'permissionOverrides']);

        $map = [];
        if ($this->role) {
            foreach ($this->role->permissions as $permission) {
                $map[$permission->key] = true;
            }
        }

        foreach ($this->permissionOverrides as $override) {
            $map[$override->key] = (bool) $override->pivot->is_granted;
        }

        return $this->resolvedPermissionMap = $map;
    }
}
