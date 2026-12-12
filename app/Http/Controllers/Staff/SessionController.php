<?php

namespace App\Http\Controllers\Staff;

use App\Enums\PaymentMethod;
use App\Enums\TableSessionStatus;
use App\Http\Controllers\Concerns\AuthorizesBranchAccess;
use App\Http\Controllers\Controller;
use App\Http\Requests\CloseTableSessionRequest;
use App\Models\TableSession;
use App\Services\BrandConfigService;
use App\Services\TableSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SessionController extends Controller
{
    use AuthorizesBranchAccess;

    public function __construct(
        private readonly TableSessionService $tableSessions,
        private readonly BrandConfigService $brandConfig,
    ) {}

    public function show(Request $request, TableSession $session): View
    {
        $session->loadMissing(['branch', 'diningTable', 'orders.items', 'verifier', 'closer']);
        $this->authorizeBranch($request, $session->branch);
        $session->orders->each->setRelation('tableSession', $session);

        return view('staff.sessions.show', [
            'session' => $session,
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }

    public function close(CloseTableSessionRequest $request, TableSession $session): RedirectResponse
    {
        $session->loadMissing(['branch', 'diningTable', 'orders']);
        $this->authorizeBranch($request, $session->branch);

        if ($session->status === TableSessionStatus::Closed) {
            return back()->with('status', 'Sesi meja sudah ditutup sebelumnya.');
        }

        $method = PaymentMethod::from($request->validated('payment_method'));
        $paidAmount = (int) $request->validated('paid_amount');
        $totalBill = $session->totalBill();

        if ($method === PaymentMethod::Cash && $paidAmount < $totalBill) {
            return back()
                ->withInput()
                ->withErrors(['paid_amount' => 'Uang tunai yang diterima kurang dari total tagihan.']);
        }

        $closed = $this->tableSessions->closeSession($session, $request->user(), $method, $paidAmount);

        $message = 'Meja '.$session->diningTable->number.' lunas ('.$method->label().') dan sesi ditutup.';
        if ($method === PaymentMethod::Cash && ($closed->change_amount ?? 0) > 0) {
            $message .= ' Kembalian: '.$this->brandConfig->formatMoney((int) $closed->change_amount).'.';
        }

        return redirect()
            ->route('staff.dashboard')
            ->with('status', $message);
    }
}
