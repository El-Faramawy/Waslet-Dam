<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Services\Admin\BookingMonitorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends AdminBaseController
{
    public function __construct(protected BookingMonitorService $bookingService)
    {
    }

    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            $filters = $request->only(['status', 'source', 'blood_bank_id']);

            return $this->bookingService->getDataTable($filters);
        }

        $banks = $this->bookingService->getActiveBanks();

        return view('Admin.Booking.index', compact('banks'));
    }

    public function show(int $id): View
    {
        $booking = $this->bookingService->findBookingDetails($id);
        abort_if($booking === null, 404);

        return view('Admin.Booking.parts.show', compact('booking'));
    }
}
