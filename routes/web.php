<?php

use App\Http\Controllers\Guest\TableOrderController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Staff\AuthController;
use App\Http\Controllers\Staff\BranchController;
use App\Http\Controllers\Staff\BrandSettingController;
use App\Http\Controllers\Staff\DashboardController;
use App\Http\Controllers\Staff\DiningTableController;
use App\Http\Controllers\Staff\KitchenController;
use App\Http\Controllers\Staff\MenuController;
use App\Http\Controllers\Staff\OrderManagementController;
use App\Http\Controllers\Staff\ReportController;
use App\Http\Controllers\Staff\RoleController;
use App\Http\Controllers\Staff\SessionController;
use App\Http\Controllers\Staff\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::prefix('m/{branch:slug}/{qrToken}')->name('guest.table.')->group(function (): void {
    Route::get('/', [TableOrderController::class, 'show'])->name('menu');
    Route::post('/order', [TableOrderController::class, 'storeOrder'])
        ->middleware('throttle:guest-order')
        ->name('order');
    Route::get('/pesanan', [TableOrderController::class, 'orders'])->name('orders');
    Route::get('/pesanan/live', [TableOrderController::class, 'ordersLivePartial'])->name('orders-live');
});

Route::prefix('staff')->name('staff.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    });

    Route::middleware(['auth', 'active.branch'])->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:orders.view')
            ->name('dashboard');
        Route::get('/dashboard/live', [DashboardController::class, 'livePartial'])
            ->middleware('permission:orders.view')
            ->name('dashboard.live');
        Route::post('/switch-branch', [DashboardController::class, 'switchBranch'])
            ->name('switch-branch');

        Route::post('/orders/{order}/approve', [OrderManagementController::class, 'approve'])
            ->middleware('permission:orders.verify')
            ->name('orders.approve');
        Route::post('/orders/{order}/reject', [OrderManagementController::class, 'reject'])
            ->middleware('permission:orders.verify')
            ->name('orders.reject');
        Route::post('/orders/{order}/status', [OrderManagementController::class, 'updateStatus'])
            ->middleware('permission:orders.kitchen,orders.verify')
            ->name('orders.status');

        Route::get('/sessions/{session}', [SessionController::class, 'show'])
            ->middleware('permission:sessions.view,sessions.close')
            ->name('sessions.show');
        Route::post('/sessions/{session}/close', [SessionController::class, 'close'])
            ->middleware('permission:sessions.close')
            ->name('sessions.close');

        Route::get('/reports', [ReportController::class, 'index'])
            ->middleware('permission:reports.view')
            ->name('reports.index');
        Route::get('/reports/export', [ReportController::class, 'exportCsv'])
            ->middleware('permission:reports.view')
            ->name('reports.export');

        Route::get('/kitchen', [KitchenController::class, 'index'])
            ->middleware('permission:orders.kitchen')
            ->name('kitchen.index');
        Route::get('/kitchen/live', [KitchenController::class, 'livePartial'])
            ->middleware('permission:orders.kitchen')
            ->name('kitchen.live');

        Route::get('/tables', [DiningTableController::class, 'index'])
            ->middleware('permission:tables.view,tables.manage,tables.print_qr')
            ->name('tables.index');
        Route::post('/tables', [DiningTableController::class, 'store'])
            ->middleware('permission:tables.manage')
            ->name('tables.store');
        Route::put('/tables/{table}', [DiningTableController::class, 'update'])
            ->middleware('permission:tables.manage')
            ->name('tables.update');
        Route::post('/tables/{table}/regenerate-qr', [DiningTableController::class, 'regenerateQr'])
            ->middleware('permission:tables.manage')
            ->name('tables.regenerate');
        Route::get('/tables/print', [DiningTableController::class, 'printAll'])
            ->middleware('permission:tables.print_qr')
            ->name('tables.print');
        Route::get('/tables/{table}/print', [DiningTableController::class, 'printSingle'])
            ->middleware('permission:tables.print_qr')
            ->name('tables.print-single');

        Route::get('/menu', [MenuController::class, 'index'])
            ->middleware('permission:menu.view,menu.manage_branch,menu.manage_global')
            ->name('menu.index');
        Route::post('/menu/categories', [MenuController::class, 'storeCategory'])
            ->middleware('permission:menu.manage_global')
            ->name('menu.categories.store');
        Route::post('/menu/items', [MenuController::class, 'storeItem'])
            ->middleware('permission:menu.manage_global')
            ->name('menu.items.store');
        Route::put('/menu/items/{menuItem}', [MenuController::class, 'updateItem'])
            ->middleware('permission:menu.manage_global')
            ->name('menu.items.update');
        Route::post('/menu/items/{menuItem}/branch-setting', [MenuController::class, 'updateBranchSetting'])
            ->middleware('permission:menu.manage_branch')
            ->name('menu.items.branch-setting');

        Route::get('/branches', [BranchController::class, 'index'])
            ->middleware('permission:branches.view,branches.manage')
            ->name('branches.index');
        Route::post('/branches', [BranchController::class, 'store'])
            ->middleware('permission:branches.manage')
            ->name('branches.store');
        Route::put('/branches/{branch}', [BranchController::class, 'update'])
            ->middleware('permission:branches.manage')
            ->name('branches.update');
        Route::post('/branches/{branch}/toggle-open', [BranchController::class, 'toggleOpenOverride'])
            ->middleware('permission:branches.manage')
            ->name('branches.toggle-open');

        Route::get('/settings/brand', [BrandSettingController::class, 'edit'])
            ->middleware('permission:brand.manage')
            ->name('settings.brand.edit');
        Route::put('/settings/brand', [BrandSettingController::class, 'update'])
            ->middleware('permission:brand.manage')
            ->name('settings.brand.update');

        Route::get('/roles', [RoleController::class, 'index'])
            ->middleware('permission:roles.manage')
            ->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])
            ->middleware('permission:roles.manage')
            ->name('roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:roles.manage')
            ->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
            ->middleware('permission:roles.manage')
            ->name('roles.destroy');

        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:users.manage')
            ->name('users.index');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('permission:users.manage')
            ->name('users.store');
        Route::put('/users/{staffUser}', [UserController::class, 'update'])
            ->middleware('permission:users.manage')
            ->name('users.update');
    });
});
