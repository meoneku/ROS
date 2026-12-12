<?php

namespace App\Http\Controllers\Staff;

use App\Enums\OrderStatus;
use App\Enums\TableSessionStatus;
use App\Http\Controllers\Concerns\AuthorizesBranchAccess;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\TableSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use AuthorizesBranchAccess;

    public function index(Request $request): View
    {
        $branch = $this->activeBranchOrAbort($request);

        return view('staff.dashboard', $this->loadDashboardData($branch));
    }

    public function livePartial(Request $request): Response
    {
        $branch = $this->activeBranchOrAbort($request);
        $data = $this->loadDashboardData($branch);

        if ($request->header('X-ROS-Digest') === $data['digest']) {
            return response()->noContent();
        }

        return response()
            ->view('staff.dashboard._live-content', $data)
            ->header('X-ROS-Digest', $data['digest']);
    }

    public function switchBranch(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasGlobalBranchAccess(), 403);

        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $branch = Branch::query()->findOrFail($validated['branch_id']);
        $request->session()->put('active_branch_id', $branch->id);

        return back()->with('status', 'Beralih ke cabang '.$branch->name.'.');
    }

    private function loadDashboardData(Branch $branch): array
    {
        $pendingOrders = Order::query()
            ->where('branch_id', $branch->id)
            ->where('status', OrderStatus::PendingApproval->value)
            ->with(['diningTable', 'tableSession', 'items'])
            ->latest('id')
            ->get();

        $tables = DiningTable::query()
            ->where('branch_id', $branch->id)
            ->where('is_active', true)
            ->with(['activeSession.orders.items'])
            ->orderBy('number')
            ->get();

        $todayPaidTotal = (int) TableSession::query()
            ->where('branch_id', $branch->id)
            ->where('status', TableSessionStatus::Closed->value)
            ->whereDate('closed_at', today())
            ->sum('paid_amount');

        $activeKitchenCount = Order::query()
            ->where('branch_id', $branch->id)
            ->whereIn('status', [
                OrderStatus::SentToKitchen->value,
                OrderStatus::Preparing->value,
                OrderStatus::Ready->value,
            ])
            ->count();

        $digest = sha1(implode('|', [
            $pendingOrders->map(fn (Order $o): string => $o->id.':'.$o->status->value)->implode(','),
            $tables->map(function (DiningTable $t): string {
                $s = $t->activeSession;

                return $t->id.':'.($s ? $s->id.':'.$s->status->value.':'.$s->orders->count().':'.$s->totalBill() : 'empty');
            })->implode(','),
            $activeKitchenCount,
            $todayPaidTotal,
        ]));

        return [
            'pendingOrders' => $pendingOrders,
            'tables' => $tables,
            'todayPaidTotal' => $todayPaidTotal,
            'activeKitchenCount' => $activeKitchenCount,
            'digest' => $digest,
        ];
    }
}
