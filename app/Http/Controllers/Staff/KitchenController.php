<?php

namespace App\Http\Controllers\Staff;

use App\Enums\OrderStatus;
use App\Http\Controllers\Concerns\AuthorizesBranchAccess;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class KitchenController extends Controller
{
    use AuthorizesBranchAccess;

    public function index(Request $request): View
    {
        $branch = $this->activeBranchOrAbort($request);

        return view('staff.kitchen.index', $this->loadKitchenData($branch));
    }

    public function livePartial(Request $request): Response
    {
        $branch = $this->activeBranchOrAbort($request);
        $data = $this->loadKitchenData($branch);

        if ($request->header('X-ROS-Digest') === $data['digest']) {
            return response()->noContent();
        }

        return response()
            ->view('staff.kitchen._live-board', $data)
            ->header('X-ROS-Digest', $data['digest']);
    }

    private function loadKitchenData(Branch $branch): array
    {
        $orders = Order::query()
            ->where('branch_id', $branch->id)
            ->whereIn('status', [
                OrderStatus::SentToKitchen->value,
                OrderStatus::Preparing->value,
                OrderStatus::Ready->value,
            ])
            ->with(['diningTable', 'tableSession', 'items'])
            ->orderBy('id')
            ->get();

        $digest = sha1($orders->map(fn (Order $o): string => $o->id.':'.$o->status->value)->implode(','));

        return [
            'sentOrders' => $orders->where('status', OrderStatus::SentToKitchen)->values(),
            'preparingOrders' => $orders->where('status', OrderStatus::Preparing)->values(),
            'readyOrders' => $orders->where('status', OrderStatus::Ready)->values(),
            'digest' => $digest,
        ];
    }
}
