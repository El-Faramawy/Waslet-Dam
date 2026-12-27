<?php

declare(strict_types=1);

namespace App\Services\Analytics;

use App\Models\BloodBank;
use App\Models\BloodStock;
use App\Models\Booking;
use App\Repositories\BloodStockRepository;
use App\Repositories\BookingRepository;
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
            'today' => ['period' => 'today', 'from' => $now->toDateString(), 'to' => $now->toDateString()],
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

        return [
            'range' => $range,
            'kpis' => $this->computeKpis($bookings),
            'charts' => $this->buildCharts($bookings),
            'top_patients' => $this->computeTopPatients($bookings),
            'low_stocks' => $lowStocks,
            'bookings' => $bookings,
            'product_summary' => $this->computeProductSummary($bookings),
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
        $uniquePatients = $bookings->pluck('patient_id')->filter()->unique()->count();

        return [
            'total_bookings' => $total,
            'collected_revenue' => (int) $done->sum('total_amount'),
            'expected_revenue' => (int) $active->sum('total_amount'),
            'units_dispensed' => (int) $done->sum('total_bags'),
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
        $byStatus = [
            'labels' => ['قيد الانتظار', 'مقبول', 'مكتمل', 'ملغي'],
            'values' => [
                $bookings->where('status', 'pending')->count(),
                $bookings->where('status', 'accepted')->count(),
                $bookings->where('status', 'done')->count(),
                $bookings->where('status', 'cancelled')->count(),
            ],
        ];

        $byProduct = [];
        $byType = [];
        $byDay = [];

        foreach ($bookings as $booking) {
            $dayKey = $booking->created_at?->format('Y-m-d') ?? '';
            if ($dayKey !== '' && $booking->status === 'done') {
                $byDay[$dayKey] = ($byDay[$dayKey] ?? 0) + (int) $booking->total_amount;
            }

            foreach ($booking->items as $item) {
                $label = $item->bloodProduct?->short_label ?? 'أخرى';
                $byProduct[$label] = ($byProduct[$label] ?? 0) + (int) $item->bags;
                $byType[$item->blood_type] = ($byType[$item->blood_type] ?? 0) + (int) $item->bags;
            }
        }

        ksort($byDay);

        return [
            'status' => $byStatus,
            'products' => ['labels' => array_keys($byProduct), 'values' => array_values($byProduct)],
            'types' => ['labels' => array_keys($byType), 'values' => array_values($byType)],
            'revenue' => ['labels' => array_keys($byDay), 'values' => array_values($byDay)],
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
                $grouped[$pid] = [
                    'name' => $booking->patient?->name ?? $booking->patient_name,
                    'phone' => $booking->patient?->phone ?? $booking->phone,
                    'blood_type' => $booking->patient?->blood_type ?? '-',
                    'orders' => 0,
                    'bags' => 0,
                    'amount' => 0,
                ];
            }
            $grouped[$pid]['orders']++;
            $grouped[$pid]['bags'] += (int) $booking->total_bags;
            if ($booking->status === 'done') {
                $grouped[$pid]['amount'] += (int) $booking->total_amount;
            }
        }

        usort($grouped, fn (array $left, array $right): int => $right['bags'] <=> $left['bags']);

        return array_slice($grouped, 0, 10);
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    protected function computeProductSummary(Collection $bookings): array
    {
        $summary = [];

        foreach ($bookings as $booking) {
            foreach ($booking->items as $item) {
                $key = ($item->bloodProduct?->short_label ?? 'أخرى') . '|' . $item->blood_type;
                if (! isset($summary[$key])) {
                    $summary[$key] = [
                        'product' => $item->bloodProduct?->short_label ?? 'أخرى',
                        'blood_type' => $item->blood_type,
                        'bags' => 0,
                        'revenue' => 0,
                    ];
                }
                $summary[$key]['bags'] += (int) $item->bags;
                if ($booking->status === 'done') {
                    $summary[$key]['revenue'] += (int) $item->subtotal;
                }
            }
        }

        return array_values($summary);
    }
}
