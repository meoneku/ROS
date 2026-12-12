<?php

namespace App\Http\Middleware;

use App\Models\Branch;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveActiveBranch
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $user->loadMissing(['role.permissions', 'permissionOverrides']);

        if ($user->hasGlobalBranchAccess()) {
            $accessibleBranches = Branch::query()->orderBy('name')->get();
            $selectedId = (int) $request->session()->get('active_branch_id', 0);
            $activeBranch = $accessibleBranches->firstWhere('id', $selectedId)
                ?? $accessibleBranches->firstWhere('is_active', true)
                ?? $accessibleBranches->first();

            if ($activeBranch) {
                $request->session()->put('active_branch_id', $activeBranch->id);
            }
        } else {
            $activeBranch = Branch::query()->find($user->effectiveBranchId());
            $accessibleBranches = $activeBranch ? collect([$activeBranch]) : collect();
        }

        $request->attributes->set('activeBranch', $activeBranch);
        View::share('activeBranch', $activeBranch);
        View::share('accessibleBranches', $accessibleBranches);

        return $next($request);
    }
}
