<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('staff.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt([...$credentials, 'is_active' => true], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi salah, atau akun sedang dinonaktifkan.']);
        }

        $request->session()->regenerate();

        $user = $request->user();
        $landingRoute = match (true) {
            $user->hasPermission('orders.view') => 'staff.dashboard',
            $user->hasPermission('orders.kitchen') => 'staff.kitchen.index',
            $user->hasPermission('reports.view') => 'staff.reports.index',
            $user->hasPermission('tables.view') => 'staff.tables.index',
            $user->hasPermission('menu.view') => 'staff.menu.index',
            $user->hasPermission('branches.view') => 'staff.branches.index',
            $user->hasPermission('roles.manage') => 'staff.roles.index',
            $user->hasPermission('users.manage') => 'staff.users.index',
            $user->hasPermission('brand.manage') => 'staff.settings.brand.edit',
            default => 'home',
        };

        return redirect()->intended(route($landingRoute));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('staff.login')->with('status', 'Anda berhasil keluar.');
    }
}
