<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\AuthorizesBranchAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMenuItemRequest;
use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MenuController extends Controller
{
    use AuthorizesBranchAccess;

    public function index(Request $request): View
    {
        $branch = $this->activeBranchOrAbort($request);

        $categories = MenuCategory::query()
            ->orderBy('sort_order')
            ->with([
                'items' => fn ($q) => $q->orderBy('sort_order')->orderBy('name'),
                'items.branchSettings' => fn ($q) => $q->where('branch_id', $branch->id),
            ])
            ->get();

        return view('staff.menu.index', [
            'categories' => $categories,
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('menu.manage_global'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        MenuCategory::query()->create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']).'-'.strtolower(Str::random(3)),
            'sort_order' => $validated['sort_order'] ?? 0,
            'is_active' => true,
        ]);

        return back()->with('status', 'Kategori menu ditambahkan.');
    }

    public function storeItem(SaveMenuItemRequest $request): RedirectResponse
    {
        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('menu', 'public')
            : null;

        $item = MenuItem::query()->create([
            'menu_category_id' => $request->validated('menu_category_id'),
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'base_price' => $request->validated('base_price'),
            'image_path' => $imagePath,
            'prep_time_minutes' => $request->validated('prep_time_minutes'),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => $request->validated('sort_order') ?? 0,
        ]);

        Branch::query()->each(function (Branch $branch) use ($item): void {
            BranchMenuItem::query()->firstOrCreate(
                ['branch_id' => $branch->id, 'menu_item_id' => $item->id],
                ['is_available' => true]
            );
        });

        return back()->with('status', 'Menu "'.$item->name.'" berhasil ditambahkan ke semua cabang.');
    }

    public function updateItem(SaveMenuItemRequest $request, MenuItem $menuItem): RedirectResponse
    {
        $imagePath = $menuItem->image_path;

        if ($request->boolean('remove_image') && $imagePath) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('menu', 'public');
        }

        $menuItem->update([
            'menu_category_id' => $request->validated('menu_category_id'),
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'base_price' => $request->validated('base_price'),
            'image_path' => $imagePath,
            'prep_time_minutes' => $request->validated('prep_time_minutes'),
            'is_active' => $request->boolean('is_active'),
            'sort_order' => $request->validated('sort_order') ?? 0,
        ]);

        return back()->with('status', 'Menu "'.$menuItem->name.'" diperbarui.');
    }

    public function updateBranchSetting(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $branch = $this->activeBranchOrAbort($request);
        abort_unless($request->user()->hasPermission('menu.manage_branch'), 403);

        $validated = $request->validate([
            'is_available' => ['nullable', 'boolean'],
            'price_override' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ]);

        BranchMenuItem::query()->updateOrCreate(
            ['branch_id' => $branch->id, 'menu_item_id' => $menuItem->id],
            [
                'is_available' => $request->boolean('is_available'),
                'price_override' => $validated['price_override'] ?? null,
            ]
        );

        return back()->with('status', 'Pengaturan cabang untuk "'.$menuItem->name.'" disimpan.');
    }
}
