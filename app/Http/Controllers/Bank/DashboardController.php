<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Models\BloodBank;
use App\Services\Analytics\BankAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends BankBaseController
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

        $data = $this->analyticsService->buildDashboard($currentBank, $period, $from, $to);

        return view('Bank.dashboard', compact('currentBank', 'data'));
    }
}
