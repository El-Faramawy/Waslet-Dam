<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Http\Requests\Bank\Booking\RatePatientRequest;
use App\Http\Requests\Bank\Booking\UpdateBookingStatusRequest;
use App\Models\BloodBank;
use App\Models\Booking;
use App\Services\BloodBank\BankOperationsService;
use App\Services\BloodBank\BankPortalViewService;
use App\Services\Notification\LiveSignalService;
use App\Services\Rating\BlindRatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends BankBaseController
{
    public function __construct(
        protected BankPortalViewService $viewService,
        protected BankOperationsService $opsService,
        protected BlindRatingService $ratingService,
        protected LiveSignalService $signalService
    ) {
    }

    public function index(Request $request): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $pageData = $this->viewService->getBookingsPageData(
            $currentBank,
            (string) $request->query('status', ''),
            (string) $request->query('source', '')
        );

        return view('Bank.bookings', array_merge(['currentBank' => $currentBank], $pageData));
    }

    public function updateStatus(UpdateBookingStatusRequest $request, Booking $booking): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->opsService->transitionBooking($currentBank, $booking, (string) $request->validated('status'));
        $this->signalService->touchBooking($booking->code, $currentBank->id, $booking->patient_id);

        return response()->json([
            'data' => null,
            'message' => 'تم تحديث حالة الحجز بنجاح.',
        ]);
    }

    public function rate(RatePatientRequest $request, Booking $booking): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank && $booking->blood_bank_id === $currentBank->id, 403);

        $data = $request->validated();
        $this->ratingService->submit(
            $booking,
            'bank',
            $currentBank->id,
            (int) $data['score'],
            $data['comment'] ?? null
        );

        return response()->json([
            'data' => null,
            'message' => 'تم حفظ تقييمك السري وسيظهر بعد 24 ساعة من إتمام الطلب.',
        ]);
    }
}
