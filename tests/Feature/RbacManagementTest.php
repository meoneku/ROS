<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RbacManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Branch $kemang;

    private Branch $dago;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->owner = User::query()->where('email', 'admin@ros.test')->firstOrFail();
        $this->kemang = Branch::query()->where('slug', 'kemang')->firstOrFail();
        $this->dago = Branch::query()->where('slug', 'dago')->firstOrFail();
    }

    public function test_custom_role_with_checked_permissions_grants_only_checked_routes(): void
    {
        $permIds = Permission::query()
            ->whereIn('key', ['tables.view', 'tables.print_qr'])
            ->pluck('id')
            ->all();

        $this->actingAs($this->owner)
            ->post(route('staff.roles.store'), [
                'name' => 'Koordinator Meja',
                'branch_id' => $this->kemang->id,
                'description' => 'Hanya mengelola pantauan meja dan cetak QR',
                'permissions' => $permIds,
            ])
            ->assertRedirect();

        $role = Role::query()->where('name', 'Koordinator Meja')->firstOrFail();

        $staff = User::query()->create([
            'name' => 'Siti Meja',
            'email' => 'siti.meja@ros.test',
            'password' => Hash::make('password'),
            'role_id' => $role->id,
            'branch_id' => $this->kemang->id,
            'is_active' => true,
        ]);

        $this->actingAs($staff)->get(route('staff.tables.index'))->assertOk();
        $this->actingAs($staff)->get(route('staff.tables.print'))->assertOk();

        $this->actingAs($staff)->get(route('staff.dashboard'))->assertForbidden();
        $this->actingAs($staff)->get(route('staff.kitchen.index'))->assertForbidden();
        $this->actingAs($staff)->get(route('staff.settings.brand.edit'))->assertForbidden();
    }

    public function test_per_user_grant_and_revoke_overrides_customize_individual_access(): void
    {
        $kasirRole = Role::query()->where('slug', 'kasir')->firstOrFail();
        $kitchenPerm = Permission::query()->where('key', 'orders.kitchen')->firstOrFail();
        $verifyPerm = Permission::query()->where('key', 'orders.verify')->firstOrFail();

        $this->actingAs($this->owner)
            ->post(route('staff.users.store'), [
                'name' => 'Kasir Hybrid',
                'email' => 'hybrid@ros.test',
                'password' => 'password',
                'role_id' => $kasirRole->id,
                'branch_id' => $this->kemang->id,
                'is_active' => true,
                'permission_overrides' => [
                    $kitchenPerm->id => 'grant',
                    $verifyPerm->id => 'revoke',
                ],
            ])
            ->assertRedirect();

        $hybridUser = User::query()->where('email', 'hybrid@ros.test')->firstOrFail();

        // Inherited from Kasir + granted orders.kitchen
        $this->actingAs($hybridUser)->get(route('staff.dashboard'))->assertOk();
        $this->actingAs($hybridUser)->get(route('staff.kitchen.index'))->assertOk();

        // Revoked orders.verify blocks approving orders
        $table = DiningTable::query()->where('branch_id', $this->kemang->id)->firstOrFail();
        $coffee = MenuItem::query()->where('slug', 'es-kopi-susu-gula-aren')->firstOrFail();

        $this->post(route('guest.table.order', ['branch' => $this->kemang->slug, 'qrToken' => $table->qr_token]), [
            'items' => [['menu_item_id' => $coffee->id, 'quantity' => 1]],
        ]);
        $order = Order::query()->firstOrFail();

        $this->actingAs($hybridUser)
            ->post(route('staff.orders.approve', $order))
            ->assertForbidden();
    }

    public function test_branch_scoped_role_locks_user_to_that_branch(): void
    {
        $baristaDagoRole = Role::query()->where('slug', 'barista-dago')->firstOrFail();

        $barista = User::query()->create([
            'name' => 'Barista Dago',
            'email' => 'barista.dago@ros.test',
            'password' => Hash::make('password'),
            'role_id' => $baristaDagoRole->id,
            'branch_id' => null,
            'is_active' => true,
        ]);

        $this->assertSame($this->dago->id, $barista->effectiveBranchId());
        $this->assertFalse($barista->canAccessBranch($this->kemang));
        $this->assertTrue($barista->canAccessBranch($this->dago));

        $this->actingAs($barista)->get(route('staff.kitchen.index'))->assertOk();
        $this->actingAs($barista)->get(route('staff.menu.index'))->assertOk();
        $this->actingAs($barista)
            ->post(route('staff.switch-branch'), ['branch_id' => $this->kemang->id])
            ->assertForbidden();
    }

    public function test_updating_role_checklist_immediately_updates_assigned_staff_access(): void
    {
        $pelayanRole = Role::query()->where('slug', 'pelayan')->firstOrFail();
        $pelayanUser = User::query()->where('email', 'pelayan.kemang@ros.test')->firstOrFail();

        $this->actingAs($pelayanUser)->get(route('staff.tables.index'))->assertForbidden();

        $newPermIds = $pelayanRole->permissions->pluck('id')->push(
            Permission::query()->where('key', 'tables.view')->firstOrFail()->id
        )->all();

        $this->actingAs($this->owner)
            ->put(route('staff.roles.update', $pelayanRole), [
                'name' => $pelayanRole->name,
                'description' => $pelayanRole->description,
                'permissions' => $newPermIds,
            ])
            ->assertRedirect();

        $pelayanUser->clearPermissionCache();
        $this->actingAs($pelayanUser)->get(route('staff.tables.index'))->assertOk();
    }
}
