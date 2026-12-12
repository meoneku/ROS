<?php

namespace App\Http\Controllers\Staff;

use App\Enums\ReportPeriod;
use App\Http\Controllers\Concerns\AuthorizesBranchAccess;
use App\Http\Controllers\Controller;
use App\Services\TransactionReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use AuthorizesBranchAccess;

    public function __construct(
        private readonly TransactionReportService $reports,
    ) {}

    public function index(Request $request): View
    {
        $params = $this->resolveReportParameters($request);
        $report = $this->reports->build(
            period: $params['period'],
            branch: $params['selectedBranch'],
            date: $params['date'],
            month: $params['month'],
            year: $params['year'],
        );

        $currentYear = (int) now(config('app.timezone'))->year;
        $years = range($currentYear - 4, $currentYear + 1);

        return view('staff.reports.index', [
            'report' => $report,
            'periods' => ReportPeriod::cases(),
            'scope' => $params['scope'],
            'canViewAllBranches' => $params['canViewAllBranches'],
            'selectedBranch' => $params['selectedBranch'],
            'years' => array_reverse($years),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $params = $this->resolveReportParameters($request);
        $report = $this->reports->build(
            period: $params['period'],
            branch: $params['selectedBranch'],
            date: $params['date'],
            month: $params['month'],
            year: $params['year'],
        );

        $branchSlug = $params['selectedBranch']?->slug ?? 'semua-cabang';
        $filename = 'laporan-transaksi-'.$params['period']->value.'-'.$branchSlug.'.csv';

        return response()->streamDownload(function () use ($report): void {
            $out = fopen('php://output', 'w');
            // Prepend UTF-8 BOM so Excel opens Indonesian text cleanly without garbled encoding.
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Waktu Bayar',
                'Kode Sesi',
                'Cabang',
                'Meja',
                'Nama Tamu',
                'Metode Bayar',
                'Subtotal',
                'Pajak',
                'Layanan',
                'Total Dibayar',
                'Kasir',
            ]);

            foreach ($report['sessions'] as $session) {
                fputcsv($out, [
                    $session->closed_at?->format('Y-m-d H:i:s') ?? '',
                    $session->session_code,
                    $session->branch?->name ?? '-',
                    $session->diningTable?->number ?? '-',
                    $session->guest_name ?: '-',
                    $session->payment_method?->label() ?? '-',
                    $session->subtotalBill(),
                    $session->taxBill(),
                    $session->serviceChargeBill(),
                    (int) $session->paid_amount,
                    $session->closer?->name ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function resolveReportParameters(Request $request): array
    {
        $user = $request->user();
        $activeBranch = $this->activeBranchOrAbort($request);
        $canViewAllBranches = $user->hasGlobalBranchAccess();

        $scope = $canViewAllBranches && $request->query('scope') === 'all' ? 'all' : 'branch';
        $selectedBranch = $scope === 'all' ? null : $activeBranch;

        $period = ReportPeriod::tryFrom((string) $request->query('period', ReportPeriod::Daily->value))
            ?? ReportPeriod::Daily;

        $yearRaw = $request->query('year');
        $year = is_numeric($yearRaw) ? (int) $yearRaw : null;

        return [
            'period' => $period,
            'scope' => $scope,
            'canViewAllBranches' => $canViewAllBranches,
            'selectedBranch' => $selectedBranch,
            'date' => $request->query('date'),
            'month' => $request->query('month'),
            'year' => $year,
        ];
    }
}
