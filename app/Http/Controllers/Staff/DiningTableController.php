<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Concerns\AuthorizesBranchAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveDiningTableRequest;
use App\Models\DiningTable;
use App\Services\BrandConfigService;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiningTableController extends Controller
{
    use AuthorizesBranchAccess;

    public function __construct(
        private readonly QrCodeService $qrCodes,
        private readonly BrandConfigService $brandConfig,
    ) {}

    public function index(Request $request): View
    {
        $branch = $this->activeBranchOrAbort($request);
        $tables = DiningTable::query()
            ->where('branch_id', $branch->id)
            ->with('activeSession')
            ->orderBy('number')
            ->get();

        $tables->each->setRelation('branch', $branch);

        $qrSvgs = $tables->mapWithKeys(fn (DiningTable $table): array => [
            $table->id => $this->qrCodes->svgForTable($table, 180),
        ]);

        return view('staff.tables.index', [
            'tables' => $tables,
            'qrSvgs' => $qrSvgs,
        ]);
    }

    public function store(SaveDiningTableRequest $request): RedirectResponse
    {
        $branch = $this->activeBranchOrAbort($request);

        DiningTable::query()->create([
            'branch_id' => $branch->id,
            'number' => $request->validated('number'),
            'label' => $request->validated('label'),
            'capacity' => $request->validated('capacity'),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('status', 'Meja baru berhasil ditambahkan.');
    }

    public function update(SaveDiningTableRequest $request, DiningTable $table): RedirectResponse
    {
        $table->loadMissing('branch');
        $this->authorizeBranch($request, $table->branch);

        $table->update([
            'number' => $request->validated('number'),
            'label' => $request->validated('label'),
            'capacity' => $request->validated('capacity'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('status', 'Data meja '.$table->number.' diperbarui.');
    }

    public function regenerateQr(Request $request, DiningTable $table): RedirectResponse
    {
        $table->loadMissing('branch');
        $this->authorizeBranch($request, $table->branch);
        abort_unless($request->user()->hasPermission('tables.manage'), 403);

        $table->regenerateQrToken();

        return back()->with('status', 'Token QR Meja '.$table->number.' dirotasi. Cetak ulang stiker QR meja ini.');
    }

    public function printAll(Request $request): View
    {
        $branch = $this->activeBranchOrAbort($request);
        $tables = DiningTable::query()
            ->where('branch_id', $branch->id)
            ->where('is_active', true)
            ->orderBy('number')
            ->get();

        $tables->each->setRelation('branch', $branch);

        $qrSvgs = $tables->mapWithKeys(fn (DiningTable $table): array => [
            $table->id => $this->qrCodes->svgForTable($table, 210),
        ]);

        return view('staff.tables.print', [
            'brand' => $this->brandConfig->resolveForBranch($branch),
            'branch' => $branch,
            'tables' => $tables,
            'qrSvgs' => $qrSvgs,
        ]);
    }

    public function printSingle(Request $request, DiningTable $table): View
    {
        $table->loadMissing('branch');
        $this->authorizeBranch($request, $table->branch);
        $branch = $table->branch;

        return view('staff.tables.print', [
            'brand' => $this->brandConfig->resolveForBranch($branch),
            'branch' => $branch,
            'tables' => collect([$table]),
            'qrSvgs' => collect([$table->id => $this->qrCodes->svgForTable($table, 220)]),
        ]);
    }
}
