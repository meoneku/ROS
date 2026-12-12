<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\AuthorizesBranchAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveBranchRequest;
use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BranchController extends Controller
{
    use AuthorizesBranchAccess;

    public function index(Request $request): View
    {
        $user = $request->user();
        $branches = $user->hasGlobalBranchAccess()
            ? Branch::query()->withCount('diningTables')->orderBy('name')->get()
            : Branch::query()->whereKey($user->effectiveBranchId())->withCount('diningTables')->get();

        return view('staff.branches.index', [
            'branches' => $branches,
        ]);
    }

    public function store(SaveBranchRequest $request): RedirectResponse
    {
        abort_unless($request->user()->hasGlobalBranchAccess(), 403);

        $data = $request->validated();
        $branch = Branch::query()->create([
            'name' => $data['name'],
            'slug' => $data['slug'] ?: Str::slug($data['name']),
            'code' => strtoupper($data['code']),
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'open_time' => $data['open_time'].':00',
            'close_time' => $data['close_time'].':00',
            'is_active' => $request->boolean('is_active', true),
            'is_open_override' => true,
            'auto_approve_max_amount' => $data['auto_approve_max_amount'],
            'auto_approve_max_qty' => $data['auto_approve_max_qty'],
            'brand_name_override' => $data['brand_name_override'] ?? null,
            'tagline_override' => $data['tagline_override'] ?? null,
        ]);

        MenuItem::query()->each(function (MenuItem $item) use ($branch): void {
            BranchMenuItem::query()->firstOrCreate(
                ['branch_id' => $branch->id, 'menu_item_id' => $item->id],
                ['is_available' => true]
            );
        });

        return back()->with('status', 'Cabang "'.$branch->name.'" berhasil dibuat.');
    }

    public function update(SaveBranchRequest $request, Branch $branch): RedirectResponse
    {
        $this->authorizeBranch($request, $branch);

        $data = $request->validated();
        $branch->update([
            'name' => $data['name'],
            'slug' => $data['slug'] ?: $branch->slug,
            'code' => strtoupper($data['code']),
            'address' => $data['address'] ?? null,
            'phone' => $data['phone'] ?? null,
            'open_time' => $data['open_time'].':00',
            'close_time' => $data['close_time'].':00',
            'is_active' => $request->boolean('is_active'),
            'auto_approve_max_amount' => $data['auto_approve_max_amount'],
            'auto_approve_max_qty' => $data['auto_approve_max_qty'],
            'brand_name_override' => $data['brand_name_override'] ?? null,
            'tagline_override' => $data['tagline_override'] ?? null,
        ]);

        return back()->with('status', 'Cabang "'.$branch->name.'" diperbarui.');
    }

    public function toggleOpenOverride(Request $request, Branch $branch): RedirectResponse
    {
        $this->authorizeBranch($request, $branch);
        abort_unless($request->user()->hasPermission('branches.manage'), 403);

        $validated = $request->validate([
            'mode' => ['required', 'in:auto,open,closed'],
        ]);

        $override = match ($validated['mode']) {
            'open' => true,
            'closed' => false,
            default => null,
        };

        $branch->update(['is_open_override' => $override]);

        return back()->with('status', 'Status operasional cabang '.$branch->name.' diperbarui.');
    }
}
