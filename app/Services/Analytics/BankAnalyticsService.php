<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Models\BloodBank;
use App\Models\BloodStock;
use App\Models\Booking;
use App\Repositories\BloodStockRepository;
use App\Repositories\BookingRepository;
use App\Services\BloodBank\BloodBankSearchService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BankAnalyticsService
{
    public function __construct(
        protected BookingRepository $bookingRepository,
        protected BloodStockRepository $stockRepository
    ) {
    }

    /**
     * @return array{period: string, from: string|null, to: string|null}
     */
    public function resolvePeriod(string $period, ?string $fromDate = null, ?string $toDate = null): array
    {
        $now = Carbon::now();

        return match ($period) {
            'today', 'day' => ['period' => 'today', 'from' => $now->toDateString(), 'to' => $now->toDateString()],
            'week' => ['period' => 'week', 'from' => $now->copy()->subDays(6)->toDateString(), 'to' => $now->toDateString()],
            'month' => ['period' => 'month', 'from' => $now->copy()->subDays(29)->toDateString(), 'to' => $now->toDateString()],
            'year' => ['period' => 'year', 'from' => $now->copy()->startOfYear()->toDateString(), 'to' => $now->toDateString()],
            'custom' => ['period' => 'custom', 'from' => $fromDate, 'to' => $toDate],
            default => ['period' => 'all', 'from' => null, 'to' => null],
        };
    }

    /**
     * @return array<string, mixed>
     */
    public function buildDashboard(BloodBank $bank, string $period, ?string $from = null, ?string $to = null): array
    {
        $range = $this->resolvePeriod($period, $from, $to);
        $bookings = $this->bookingRepository->getForBankPeriod($bank->id, $range['from'], $range['to']);
        $stocks = $this->stockRepository->getByBank($bank->id);
        $lowStocks = $stocks->filter(fn (BloodStock $row): bool => $row->quantity <= 5)->values();

        $kpis = $this->computeKpis($bookings);
        $totalCollected = max(1, (int) $kpis['collected_revenue']);

        return [
            'range' => $range,
            'range_subtitle' => $this->formatRangeSubtitle($range),
            'kpis' => $kpis,
            'charts' => $this->buildCharts($bookings),
            'top_patients' => $this->computeTopPatients($bookings),
            'low_stocks' => $lowStocks,
            'bookings' => $bookings,
            'product_summary' => $this->computeProductSummary($bookings, $stocks, $totalCollected),
            'type_summary' => $this->computeTypeSummary($bookings),
        ];
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<string, int|float>
     */
    protected function computeKpis(Collection $bookings): array
    {
        $total = $bookings->count();
        $done = $bookings->where('status', 'done');
        $active = $bookings->whereIn('status', ['pending', 'accepted']);
        $cancelled = $bookings->where('status', 'cancelled');
        $nonCancelled = $bookings->where('status', '!=', 'cancelled');
        $uniquePatients = $bookings->pluck('patient_id')->filter()->unique()->count();

        return [
            'total_bookings' => $total,
            'collected_revenue' => (int) $done->sum('total_amount'),
            'expected_revenue' => (int) $active->sum('total_amount'),
            'cancelled_revenue' => (int) $cancelled->sum('total_amount'),
            'units_dispensed' => (int) $done->sum('total_bags'),
            'units_requested' => (int) $nonCancelled->sum('total_bags'),
            'donors_total' => (int) $nonCancelled->sum('donors_required'),
            'completion_rate' => $total > 0 ? round(($done->count() / $total) * 100, 1) : 0.0,
            'registered_patients' => $uniquePatients,
        ];
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<string, array<string, mixed>>
     */
    protected function buildCharts(Collection $bookings): array
    {
        $byProduct = [];
        $byType = array_fill_keys(BloodBankSearchService::BLOOD_TYPES, 0);
        $revByDay = [];
        $ordersByDay = [];

        foreach ($bookings as $booking) {
            $dayKey = $booking->created_at?->format('Y-m-d') ?? '';
            if ($dayKey !== '') {
                $ordersByDay[$dayKey] = ($ordersByDay[$dayKey] ?? 0) + 1;
                if ($booking->status === 'done') {
                    $revByDay[$dayKey] = ($revByDay[$dayKey] ?? 0) + (int) $booking->total_amount;
                }
            }
            foreach ($booking->items as $item) {
                $label = $item->bloodProduct?->short_label ?? 'أخرى';
                $byProduct[$label] = ($byProduct[$label] ?? 0) + (int) $item->bags;
                $byType[$item->blood_type] = ($byType[$item->blood_type] ?? 0) + (int) $item->bags;
            }
        }

        $dayKeys = array_values(array_unique(array_merge(array_keys($ordersByDay), array_keys($revByDay))));
        sort($dayKeys);

        return [
            'status' => [
                'labels' => ['قيد الانتظار', 'مقبول', 'مكتمل', 'ملغي'],
                'values' => [
                    $bookings->where('status', 'pending')->count(),
                    $bookings->where('status', 'accepted')->count(),
                    $bookings->where('status', 'done')->count(),
                    $bookings->where('status', 'cancelled')->count(),
                ],
            ],
            'products' => ['labels' => array_keys($byProduct), 'values' => array_values($byProduct)],
            'types' => ['labels' => array_keys($byType), 'values' => array_values($byType)],
            'revenue' => [
                'labels' => $dayKeys,
                'values' => array_map(fn (string $key): int => $revByDay[$key] ?? 0, $dayKeys),
                'orders' => array_map(fn (string $key): int => $ordersByDay[$key] ?? 0, $dayKeys),
            ],
        ];
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    protected function computeTopPatients(Collection $bookings): array
    {
        $grouped = [];

        foreach ($bookings->whereNotNull('patient_id') as $booking) {
            $pid = (int) $booking->patient_id;
            if (! isset($grouped[$pid])) {
                $conditions = $booking->patient?->chronicConditions?->pluck('label')->all() ?? [];
                $grouped[$pid] = [
                    'name' => $booking->patient?->name ?? $booking->patient_name,
                    'phone' => $booking->patient?->phone ?? $booking->phone,
                    'blood_type' => $booking->patient?->blood_type ?? '-',
                    'conditions' => $conditions,
                    'orders' => 0,
                    'bags' => 0,
                    'amount' => 0,
                    'last_at' => $booking->created_at?->format('Y-m-d') ?? '-',
                ];
            }
            $grouped[$pid]['orders']++;
            $grouped[$pid]['bags'] += (int) $booking->total_bags;
            if ($booking->status === 'done') {
                $grouped[$pid]['amount'] += (int) $booking->total_amount;
            }
        }

        usort($grouped, fn (array $left, array $right): int => $right['bags'] <=> $left['bags']);

        $top = array_slice($grouped, 0, 10);
        foreach (array_keys($top) as $idx) {
            $top[$idx]['rank'] = $idx + 1;
            $top[$idx]['rank_class'] = match ($idx) {
                0 => 'r1',
                1 => 'r2',
                2 => 'r3',
                default => '',
            };
        }

        return $top;
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @param  Collection<int, BloodStock>  $stocks
     * @return array<int, array<string, mixed>>
     */
    protected function computeProductSummary(Collection $bookings, Collection $stocks, int $totalCollected): array
    {
        $stockTotals = [];
        foreach ($stocks as $stock) {
            $label = $stock->bloodProduct?->short_label ?? 'أخرى';
            $stockTotals[$label] = ($stockTotals[$label] ?? 0) + (int) $stock->quantity;
        }

        $summary = [];
        foreach ($bookings as $booking) {
            foreach ($booking->items as $item) {
                $label = $item->bloodProduct?->short_label ?? 'أخرى';
                if (! isset($summary[$label])) {
                    $summary[$label] = [
                        'product' => $label,
                        'current_stock' => $stockTotals[$label] ?? 0,
                        'orders' => 0,
                        'bags' => 0,
                        'revenue' => 0,
                        'revenue_pct' => 0.0,
                    ];
                }
                $summary[$label]['orders']++;
                $summary[$label]['bags'] += (int) $item->bags;
                if ($booking->status === 'done') {
                    $summary[$label]['revenue'] += (int) $item->subtotal;
                }
            }
        }

        foreach ($summary as $key => $row) {
            $summary[$key]['revenue_pct'] = round(($row['revenue'] / $totalCollected) * 100, 1);
        }

        return array_values($summary);
    }

    /**
     * @param  array{period: string, from: string|null, to: string|null}  $range
     */
    protected function formatRangeSubtitle(array $range): string
    {
        return match ($range['period']) {
            'today' => 'اليوم',
            'week' => 'خلال آخر 7 أيام',
            'month' => 'خلال آخر 30 يوم',
            'year' => 'خلال العام الحالي',
            'all' => 'منذ بداية التشغيل',
            'custom' => 'من ' . ($range['from'] ?: '-') . ' إلى ' . ($range['to'] ?: '-'),
            default => 'خلال الفترة المختارة',
        };
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    protected function computeTypeSummary(Collection $bookings): array
    {
        $map = [];
        foreach (BloodBankSearchService::BLOOD_TYPES as $type) {
            $map[$type] = ['blood_type' => $type, 'orders' => 0, 'bags' => 0, 'revenue' => 0];
        }

        foreach ($bookings as $booking) {
            foreach ($booking->items as $item) {
                $type = $item->blood_type;
                if (! isset($map[$type])) {
                    continue;
                }
                $map[$type]['orders']++;
                $map[$type]['bags'] += (int) $item->bags;
                if ($booking->status === 'done') {
                    $map[$type]['revenue'] += (int) $item->subtotal;
                }
            }
        }

        return array_values($map);
    }
}
