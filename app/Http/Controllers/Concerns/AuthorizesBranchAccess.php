<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Branch;
use Illuminate\Http\Request;

trait AuthorizesBranchAccess
{
    protected function activeBranchOrAbort(Request $request): Branch
    {
        $branch = $request->attributes->get('activeBranch');
        abort_if(! $branch, 403, 'Tidak ada cabang aktif untuk akun Anda.');

        return $branch;
    }

    protected function authorizeBranch(Request $request, Branch $branch): void
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessBranch($branch), 403, 'Anda tidak berwenang mengakses cabang ini.');
    }
}
