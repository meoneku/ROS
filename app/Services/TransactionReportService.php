<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\ReportPeriod;
use App\Enums\TableSessionStatus;
use App\Models\Branch;
use App\Models\TableSession;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class TransactionReportService
{
    public function resolveRange(
        ReportPeriod $period,
        ?string $date = null,
        ?string $month = null,
        ?int $year = null,
    ): array {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);

        $anchorDate = $this->parseDateOrFallback($date, $now, $tz);
        $anchorMonth = $this->parseMonthOrFallback($month, $now, $tz);
        $anchorYear = ($year !== null && $year >= 2000 && $year <= 2100) ? $year : $now->year;

        return match ($period) {
            ReportPeriod::Daily => [
                'start' => $anchorDate->startOfDay(),
                'end' => $anchorDate->endOfDay(),
                'prevStart' => $anchorDate->subDay()->startOfDay(),
                'prevEnd' => $anchorDate->subDay()->endOfDay(),
                'label' => 'Harian - '.$anchorDate->translatedFormat('d M Y'),
                'inputDate' => $anchorDate->format('Y-m-d'),
                'inputMonth' => $anchorMonth->format('Y-m'),
                'inputYear' => $anchorYear,
            ],
            ReportPeriod::Weekly => (function () use ($anchorDate, $anchorMonth, $anchorYear): array {
                $start = $anchorDate->startOfWeek(CarbonImmutable::MONDAY);
                $end = $anchorDate->endOfWeek(CarbonImmutable::SUNDAY);

                return [
                    'start' => $start,
                    'end' => $end,
                    'prevStart' => $start->subWeek(),
                    'prevEnd' => $end->subWeek(),
                    'label' => 'Mingguan - '.$start->format('d M').' s/d '.$end->format('d M Y'),
                    'inputDate' => $anchorDate->format('Y-m-d'),
                    'inputMonth' => $anchorMonth->format('Y-m'),
                    'inputYear' => $anchorYear,
                ];
            })(),
            ReportPeriod::Monthly => [
                'start' => $anchorMonth->startOfMonth(),
                'end' => $anchorMonth->endOfMonth(),
                'prevStart' => $anchorMonth->subMonthNoOverflow()->startOfMonth(),
                'prevEnd' => $anchorMonth->subMonthNoOverflow()->endOfMonth(),
                'label' => 'Bulanan - '.$anchorMonth->translatedFormat('F Y'),
                'inputDate' => $anchorDate->format('Y-m-d'),
                'inputMonth' => $anchorMonth->format('Y-m'),
                'inputYear' => $anchorYear,
            ],
            ReportPeriod::Yearly => (function () use ($anchorDate, $anchorMonth, $anchorYear, $tz): array {
                $start = CarbonImmutable::create($anchorYear, 1, 1, 0, 0, 0, $tz);
                $end = $start->endOfYear();

                return [
                    'start' => $start,
                    'end' => $end,
                    'prevStart' => $start->subYear(),
                    'prevEnd' => $end->subYear(),
                    'label' => 'Tahunan - '.$anchorYear,
                    'inputDate' => $anchorDate->format('Y-m-d'),
                    'inputMonth' => $anchorMonth->format('Y-m'),
                    'inputYear' => $anchorYear,
                ];
            })(),
        };
    }

    public function build(
        ReportPeriod $period,
        ?Branch $branch = null,
        ?string $date = null,
        ?string $month = null,
        ?int $year = null,
    ): array {
        $range = $this->resolveRange($period, $date, $month, $year);

        $sessions = $this->queryPaidSessions($branch, $range['start'], $range['end']);
        $previousRevenue = (int) TableSession::query()
            ->where('status', TableSessionStatus::Closed->value)
            ->whereNotNull('paid_amount')
            ->whereNotNull('payment_method')
            ->when($branch !== null, fn ($q) => $q->where('branch_id', $branch->id))
            ->whereBetween('closed_at', [$range['prevStart'], $range['prevEnd']])
            ->sum('paid_amount');

        $revenue = (int) $sessions->sum('paid_amount');
        $count = $sessions->count();
        $subtotal = 0;
        $tax = 0;
        $serviceCharge = 0;

        foreach ($sessions as $session) {
            $subtotal += $session->subtotalBill();
            $tax += $session->taxBill();
            $serviceCharge += $session->serviceChargeBill();
        }

        $growthPercent = $previousRevenue > 0
            ? round((($revenue - $previousRevenue) / $previousRevenue) * 100, 1)
            : null;

        return [
            'period' => $period,
            'range' => $range,
            'summary' => [
                'revenue' => $revenue,
                'transactions_count' => $count,
                'average_ticket' => $count > 0 ? (int) round($revenue / $count) : 0,
                'subtotal' => $subtotal,
                'tax' => $tax,
                'service_charge' => $serviceCharge,
                'previous_revenue' => $previousRevenue,
                'growth_percent' => $growthPercent,
            ],
            'buckets' => $this->buildBuckets($period, $range['start'], $range['end'], $sessions),
            'payment_methods' => $this->buildPaymentBreakdown($sessions, $revenue),
            'top_items' => $this->buildTopItems($sessions),
            'sessions' => $sessions,
        ];
    }

    private function queryPaidSessions(?Branch $branch, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        // Only count settled sessions with payment recorded so rejected prank sessions are excluded.
        return TableSession::query()
            ->where('status', TableSessionStatus::Closed->value)
            ->whereNotNull('paid_amount')
            ->whereNotNull('payment_method')
            ->when($branch !== null, fn ($q) => $q->where('branch_id', $branch->id))
            ->whereBetween('closed_at', [$start, $end])
            ->with(['branch', 'diningTable', 'closer', 'orders.items'])
            ->orderByDesc('closed_at')
            ->get();
    }

    private function buildBuckets(
        ReportPeriod $period,
        CarbonImmutable $start,
        CarbonImmutable $end,
        Collection $sessions,
    ): array {
        $tz = (string) config('app.timezone', 'Asia/Jakarta');
        $buckets = [];

        if ($period === ReportPeriod::Daily) {
            for ($h = 0; $h < 24; $h++) {
                $key = str_pad((string) $h, 2, '0', STR_PAD_LEFT);
                $buckets[$key] = ['key' => $key, 'label' => $key.':00', 'transactions_count' => 0, 'revenue' => 0];
            }
        } elseif ($period === ReportPeriod::Weekly) {
            $dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
            for ($d = 0; $d < 7; $d++) {
                $cursor = $start->addDays($d);
                $key = $cursor->format('Y-m-d');
                $buckets[$key] = ['key' => $key, 'label' => $dayNames[$d].' '.$cursor->format('d'), 'transactions_count' => 0, 'revenue' => 0];
            }
        } elseif ($period === ReportPeriod::Monthly) {
            $daysInMonth = $start->daysInMonth;
            for ($d = 1; $d <= $daysInMonth; $d++) {
                $key = str_pad((string) $d, 2, '0', STR_PAD_LEFT);
                $buckets[$key] = ['key' => $key, 'label' => $key, 'transactions_count' => 0, 'revenue' => 0];
            }
        } else {
            $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            for ($m = 1; $m <= 12; $m++) {
                $key = str_pad((string) $m, 2, '0', STR_PAD_LEFT);
                $buckets[$key] = ['key' => $key, 'label' => $monthNames[$m - 1], 'transactions_count' => 0, 'revenue' => 0];
            }
        }

        foreach ($sessions as $session) {
            if (! $session->closed_at) {
                continue;
            }
            $closedAt = $session->closed_at->timezone($tz);
            $bucketKey = match ($period) {
                ReportPeriod::Daily => $closedAt->format('H'),
                ReportPeriod::Weekly => $closedAt->format('Y-m-d'),
                ReportPeriod::Monthly => $closedAt->format('d'),
                ReportPeriod::Yearly => $closedAt->format('m'),
            };

            if (isset($buckets[$bucketKey])) {
                $buckets[$bucketKey]['transactions_count'] += 1;
                $buckets[$bucketKey]['revenue'] += (int) $session->paid_amount;
            }
        }

        $maxRevenue = max(1, (int) collect($buckets)->max('revenue'));

        return array_values(array_map(function (array $bucket) use ($maxRevenue): array {
            $bucket['height_percent'] = $bucket['revenue'] > 0
                ? max(8, (int) round(($bucket['revenue'] / $maxRevenue) * 100))
                : 0;

            return $bucket;
        }, $buckets));
    }

    private function buildPaymentBreakdown(Collection $sessions, int $totalRevenue): array
    {
        $rows = [];
        foreach (PaymentMethod::cases() as $method) {
            $matched = $sessions->filter(fn (TableSession $s): bool => $s->payment_method === $method);
            $rev = (int) $matched->sum('paid_amount');
            $rows[] = [
                'method' => $method->value,
                'label' => $method->label(),
                'count' => $matched->count(),
                'revenue' => $rev,
                'share_percent' => $totalRevenue > 0 ? round(($rev / $totalRevenue) * 100, 1) : 0.0,
            ];
        }

        return $rows;
    }

    private function buildTopItems(Collection $sessions): array
    {
        $aggregated = [];
        foreach ($sessions as $session) {
            foreach ($session->billableOrders() as $order) {
                foreach ($order->items as $item) {
                    $key = $item->item_name;
                    if (! isset($aggregated[$key])) {
                        $aggregated[$key] = ['item_name' => $key, 'quantity' => 0, 'revenue' => 0];
                    }
                    $aggregated[$key]['quantity'] += (int) $item->quantity;
                    $aggregated[$key]['revenue'] += (int) $item->line_total;
                }
            }
        }

        usort($aggregated, fn (array $a, array $b): int => $b['quantity'] <=> $a['quantity'] ?: $b['revenue'] <=> $a['revenue']);

        return array_slice($aggregated, 0, 8);
    }

    private function parseDateOrFallback(?string $value, CarbonImmutable $fallback, string $tz): CarbonImmutable
    {
        if (filled($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            try {
                return CarbonImmutable::createFromFormat('Y-m-d', $value, $tz);
            } catch (\Throwable) {
                return $fallback;
            }
        }

        return $fallback;
    }

    private function parseMonthOrFallback(?string $value, CarbonImmutable $fallback, string $tz): CarbonImmutable
    {
        if (filled($value) && preg_match('/^\d{4}-\d{2}$/', $value)) {
            try {
                return CarbonImmutable::createFromFormat('Y-m-d', $value.'-01', $tz);
            } catch (\Throwable) {
                return $fallback;
            }
        }

        return $fallback;
    }
}
