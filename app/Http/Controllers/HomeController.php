<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Services\BrandConfigService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(BrandConfigService $brandConfig): View
    {
        $branches = Branch::query()
            ->where('is_active', true)
            ->with(['diningTables' => fn ($q) => $q->where('is_active', true)->orderBy('number')->limit(4)])
            ->orderBy('name')
            ->get();

        return view('welcome', [
            'brand' => $brandConfig->resolveForBranch(),
            'branches' => $branches,
        ]);
    }
}
