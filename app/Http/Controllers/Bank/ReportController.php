<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Models\BloodBank;
use App\Services\Analytics\BankAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends BankBaseController
{
    public function __construct(protected BankAnalyticsService $analyticsService)
    {
    }

    public function index(Request $request): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $period = (string) $request->query('period', 'month');
        $from = $request->query('from') ? (string) $request->query('from') : null;
        $to = $request->query('to') ? (string) $request->query('to') : null;

        $report = $this->analyticsService->buildDashboard($currentBank, $period, $from, $to);

        return view('Bank.reports', compact('currentBank', 'report'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $period = (string) $request->query('period', 'all');
        $from = $request->query('from') ? (string) $request->query('from') : null;
        $to = $request->query('to') ? (string) $request->query('to') : null;
        $report = $this->analyticsService->buildDashboard($currentBank, $period, $from, $to);

        return response()->streamDownload(function () use ($report): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['الكود', 'المريض', 'الهاتف', 'المصدر', 'الأكياس', 'المبلغ', 'الحالة', 'التاريخ']);

            foreach ($report['bookings'] as $booking) {
                fputcsv($handle, [
                    $booking->code,
                    $booking->patient_name,
                    $booking->phone,
                    $booking->source,
                    $booking->total_bags,
                    $booking->total_amount,
                    $booking->status,
                    $booking->created_at?->format('Y-m-d H:i') ?? '-',
                ]);
            }
            fclose($handle);
        }, 'bank-report.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
