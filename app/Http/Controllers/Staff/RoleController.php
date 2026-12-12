<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\AuthorizesBranchAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveRoleRequest;
use App\Models\Branch;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    use AuthorizesBranchAccess;

    public function index(Request $request): View
    {
        $caller = $request->user();
        $activeBranch = $request->attributes->get('activeBranch');

        $rolesQuery = Role::query()
            ->with(['branch', 'permissions'])
            ->withCount('users')
            ->orderByDesc('is_super_admin')
            ->orderBy('name');

        if (! $caller->hasGlobalBranchAccess() && $activeBranch) {
            $rolesQuery->where(function ($q) use ($activeBranch): void {
                $q->whereNull('branch_id')->orWhere('branch_id', $activeBranch->id);
            });
        }

        $permissionGroups = Permission::query()
            ->orderBy('sort_order')
            ->get()
            ->groupBy('group_name');

        $branches = $caller->hasGlobalBranchAccess()
            ? Branch::query()->orderBy('name')->get()
            : Branch::query()->whereKey($activeBranch?->id)->get();

        return view('staff.roles.index', [
            'roles' => $rolesQuery->get(),
            'permissionGroups' => $permissionGroups,
            'branches' => $branches,
        ]);
    }

    public function store(SaveRoleRequest $request): RedirectResponse
    {
        $caller = $request->user();
        $data = $request->validated();

        $branchId = $caller->hasGlobalBranchAccess()
            ? (filled($data['branch_id'] ?? null) ? (int) $data['branch_id'] : null)
            : $caller->effectiveBranchId();

        $isSuperAdmin = $caller->isSuperAdmin() && $request->boolean('is_super_admin');

        $role = Role::query()->create([
            'name' => $data['name'],
            'branch_id' => $isSuperAdmin ? null : $branchId,
            'is_super_admin' => $isSuperAdmin,
            'description' => $data['description'] ?? null,
        ]);

        $role->syncPermissionsByIds($data['permissions'] ?? []);

        return back()->with('status', 'Jabatan "'.$role->name.'" berhasil dibuat.');
    }

    public function update(SaveRoleRequest $request, Role $role): RedirectResponse
    {
        $caller = $request->user();
        $this->authorizeRoleMutation($caller, $role);

        $data = $request->validated();
        $branchId = $caller->hasGlobalBranchAccess()
            ? (filled($data['branch_id'] ?? null) ? (int) $data['branch_id'] : null)
            : $caller->effectiveBranchId();

        $isSuperAdmin = $caller->isSuperAdmin()
            ? $request->boolean('is_super_admin')
            : $role->is_super_admin;

        $role->update([
            'name' => $data['name'],
            'branch_id' => $isSuperAdmin ? null : $branchId,
            'is_super_admin' => $isSuperAdmin,
            'description' => $data['description'] ?? null,
        ]);

        $role->syncPermissionsByIds($data['permissions'] ?? []);

        return back()->with('status', 'Hak akses jabatan "'.$role->name.'" diperbarui.');
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        $caller = $request->user();
        abort_unless($caller->hasPermission('roles.manage'), 403);
        $this->authorizeRoleMutation($caller, $role);

        if ($role->is_super_admin) {
            return back()->withErrors(['role' => 'Jabatan Super Admin tidak dapat dihapus.']);
        }

        if ($role->users()->exists()) {
            return back()->withErrors(['role' => 'Jabatan masih dipakai oleh akun staf. Pindahkan staf terlebih dahulu.']);
        }

        $name = $role->name;
        $role->delete();

        return back()->with('status', 'Jabatan "'.$name.'" dihapus.');
    }

    private function authorizeRoleMutation($caller, Role $role): void
    {
        if ($role->is_super_admin && ! $caller->isSuperAdmin()) {
            abort(403, 'Hanya Super Admin yang dapat mengubah jabatan ini.');
        }

        if (! $caller->hasGlobalBranchAccess() && $role->branch_id !== $caller->effectiveBranchId()) {
            abort(403, 'Anda hanya dapat mengubah jabatan khusus cabang Anda.');
        }
    }
}
