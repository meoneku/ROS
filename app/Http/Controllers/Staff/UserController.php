<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveStaffUserRequest;
use App\Models\Branch;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $caller = $request->user();
        $activeBranch = $request->attributes->get('activeBranch');

        $usersQuery = User::query()
            ->with(['branch', 'role.branch', 'role.permissions', 'permissionOverrides'])
            ->orderBy('name');

        if (! $caller->hasGlobalBranchAccess() && $activeBranch) {
            $usersQuery->where('branch_id', $activeBranch->id);
        }

        $rolesQuery = Role::query()->with('branch')->orderByDesc('is_super_admin')->orderBy('name');
        if (! $caller->isSuperAdmin()) {
            $rolesQuery->where('is_super_admin', false);
        }
        if (! $caller->hasGlobalBranchAccess() && $activeBranch) {
            $rolesQuery->where(function ($q) use ($activeBranch): void {
                $q->whereNull('branch_id')->orWhere('branch_id', $activeBranch->id);
            });
        }

        $branches = $caller->hasGlobalBranchAccess()
            ? Branch::query()->orderBy('name')->get()
            : Branch::query()->whereKey($activeBranch?->id)->get();

        $permissionGroups = Permission::query()
            ->orderBy('sort_order')
            ->get()
            ->groupBy('group_name');

        return view('staff.users.index', [
            'users' => $usersQuery->get(),
            'roles' => $rolesQuery->get(),
            'branches' => $branches,
            'permissionGroups' => $permissionGroups,
        ]);
    }

    public function store(SaveStaffUserRequest $request): RedirectResponse
    {
        $caller = $request->user();
        $data = $request->validated();
        $role = Role::query()->findOrFail($data['role_id']);

        if ($role->is_super_admin && ! $caller->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat menetapkan jabatan Super Admin.');
        }

        $branchId = $this->resolveBranchId($caller, $role, $data['branch_id'] ?? null);

        $staff = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_id' => $role->id,
            'branch_id' => $branchId,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $staff->syncPermissionOverrides($data['permission_overrides'] ?? []);

        return back()->with('status', 'Akun staf baru berhasil ditambahkan.');
    }

    public function update(SaveStaffUserRequest $request, User $staffUser): RedirectResponse
    {
        $staffUser->loadMissing('role');
        $caller = $request->user();

        if ($staffUser->isSuperAdmin() && ! $caller->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengubah akun Super Admin.');
        }

        if (! $caller->hasGlobalBranchAccess() && $staffUser->effectiveBranchId() !== $caller->effectiveBranchId()) {
            abort(403, 'Anda tidak berwenang mengubah akun staf cabang lain.');
        }

        $data = $request->validated();
        $role = Role::query()->findOrFail($data['role_id']);

        if ($role->is_super_admin && ! $caller->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat menetapkan jabatan Super Admin.');
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role_id' => $role->id,
            'branch_id' => $this->resolveBranchId($caller, $role, $data['branch_id'] ?? null),
            'is_active' => $request->boolean('is_active'),
        ];

        if (filled($data['password'] ?? null)) {
            $payload['password'] = Hash::make($data['password']);
        }

        $staffUser->update($payload);
        $staffUser->syncPermissionOverrides($data['permission_overrides'] ?? []);

        return back()->with('status', 'Data staf "'.$staffUser->name.'" dan hak akses individualnya diperbarui.');
    }

    private function resolveBranchId(User $caller, Role $role, mixed $requestedBranchId): ?int
    {
        if ($role->is_super_admin) {
            return null;
        }

        if ($role->branch_id !== null) {
            return $role->branch_id;
        }

        if (! $caller->hasGlobalBranchAccess()) {
            return $caller->effectiveBranchId();
        }

        return filled($requestedBranchId) ? (int) $requestedBranchId : null;
    }
}
