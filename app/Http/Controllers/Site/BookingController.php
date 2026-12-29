<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Requests\Site\Booking\StoreDirectBookingRequest;
use App\Models\Patient;
use App\Repositories\BloodBankRepository;
use App\Repositories\CityRepository;
use App\Services\BloodBank\BankPricingService;
use App\Services\BloodBank\BloodBankSearchService;
use App\Services\Booking\BookingService;
use App\Services\Notification\LiveSignalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends SiteBaseController
{
    public function __construct(
        protected BookingService $bookingService,
        protected BankPricingService $pricingService,
        protected BloodBankRepository $bankRepository,
        protected CityRepository $cityRepository,
        protected LiveSignalService $signalService
    ) {
    }

    public function create(Request $request): View
    {
        $bankCode = (string) $request->query('bank', '');
        $bank = $this->bankRepository->findByLogin($bankCode);
        abort_if($bank === null || ! $bank->is_active, 404);

        $catalog = $this->pricingService->getBankCatalog($bank);
        $cities = $this->cityRepository->getAllActive();
        $bloodTypes = BloodBankSearchService::BLOOD_TYPES;
        $preselectKind = (string) $request->query('kind', 'blood');
        $preselectType = (string) $request->query('type', 'A+');
        $currentPatient = patient()->user();
        $bank = $catalog['bank'];
        $products = $catalog['products'];
        $hasSavedId = $currentPatient?->id_document_id !== null;
        $hasSavedLetter = $currentPatient?->report_document_id !== null;

        return view('Site.booking', compact(
            'bank',
            'products',
            'catalog',
            'cities',
            'bloodTypes',
            'preselectKind',
            'preselectType',
            'currentPatient',
            'hasSavedId',
            'hasSavedLetter'
        ));
    }

    public function store(StoreDirectBookingRequest $request): JsonResponse
    {
        $currentUser = patient()->user();
        $activePatient = $currentUser instanceof Patient ? $currentUser : null;

        $booking = $this->bookingService->createDirectBooking(
            $request->validated(),
            $activePatient,
            $request->file('letter_file'),
            $request->file('id_file')
        );

        $bookCodes = (array) $request->session()->get('guest_booking_codes', []);
        $bookCodes[] = $booking->code;
        $request->session()->put('guest_booking_codes', array_values(array_unique($bookCodes)));
        $this->signalService->touchBooking($booking->code, $booking->blood_bank_id, $booking->patient_id);

        return response()->json([
            'data' => [
                'code' => $booking->code,
                'total_amount' => $booking->total_amount,
            ],
            'message' => 'تم تأكيد حجزك بنجاح برقم ' . $booking->code,
        ]);
    }
}
