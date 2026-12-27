<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Http\Requests\Bank\Booking\RatePatientRequest;
use App\Http\Requests\Bank\Booking\UpdateBookingStatusRequest;
use App\Models\BloodBank;
use App\Models\Booking;
use App\Repositories\BookingRepository;
use App\Services\BloodBank\BankOperationsService;
use App\Services\Rating\BlindRatingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends BankBaseController
{
    public function __construct(
        protected BookingRepository $bookingRepository,
        protected BankOperationsService $opsService,
        protected BlindRatingService $ratingService
    ) {
    }

    public function index(Request $request): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $query = $this->bookingRepository->getBankDataTableQuery($currentBank->id);
        $status = (string) $request->query('status', '');
        $source = (string) $request->query('source', '');

        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($source !== '') {
            $query->where('source', $source);
        }

        $bookings = $query->paginate(20)->withQueryString();

        return view('Bank.bookings', compact('currentBank', 'bookings', 'status', 'source'));
    }

    public function updateStatus(UpdateBookingStatusRequest $request, Booking $booking): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->opsService->transitionBooking(
            $currentBank,
            $booking,
            (string) $request->validated('status')
        );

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
