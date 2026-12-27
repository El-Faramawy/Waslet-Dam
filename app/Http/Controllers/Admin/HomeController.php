<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Services\Admin\DashboardService;
use Illuminate\Contracts\View\View;

class HomeController extends AdminBaseController
{
    public function __construct(protected DashboardService $dashboardService)
    {
    }

    public function index(): View
    {
        $stats = $this->dashboardService->getDashboardStats();

        return view('Admin.index', [
            'stats' => $stats,
            'bookingSummary' => $stats['booking_summary'] ?? [],
            'ratingSummary' => $stats['rating_summary'] ?? ['average' => 0, 'count' => 0],
            'stockByType' => $stats['stock_by_type'] ?? [],
            'stockByProduct' => $stats['stock_by_product'] ?? [],
            'totalUnits' => $stats['total_units'] ?? 0,
        ]);
    }
}
