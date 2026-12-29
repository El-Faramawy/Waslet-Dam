<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Requests\Site\BloodRequest\SelectRequestOfferRequest;
use App\Http\Requests\Site\BloodRequest\StoreBloodRequestRequest;
use App\Models\Patient;
use App\Repositories\BloodProductRepository;
use App\Repositories\BloodRequestOfferRepository;
use App\Repositories\BloodRequestRepository;
use App\Repositories\CityRepository;
use App\Services\BloodRequest\BroadcastRequestService;
use App\Services\BloodRequest\RequestOfferPayloadService;
use App\Services\Notification\LiveSignalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BloodRequestController extends SiteBaseController
{
    public function __construct(
        protected BroadcastRequestService $broadcastService,
        protected RequestOfferPayloadService $offerPayloadService,
        protected BloodRequestRepository $requestRepository,
        protected BloodRequestOfferRepository $offerRepository,
        protected BloodProductRepository $productRepository,
        protected CityRepository $cityRepository,
        protected LiveSignalService $signalService
    ) {
    }

    public function index(Request $request): View
    {
        $products = $this->productRepository->getAllActive();
        $cities = $this->cityRepository->getAllActive();
        $bloodTypes = $this->offerPayloadService->bloodTypes();
        $trackCode = (string) $request->query('code', '');
        $tracked = $trackCode !== '' ? $this->requestRepository->findByCode($trackCode) : null;
        $trackedOffers = $tracked !== null ? $this->offerPayloadService->formatOffersForPatient($tracked) : [];
        $preselectKind = (string) $request->query('kind', 'blood');
        $preselectType = (string) $request->query('type', 'A+');
        $currentPatient = patient()->user();
        $hasSavedId = $currentPatient?->id_document_id !== null;
        $hasSavedLetter = $currentPatient?->report_document_id !== null;

        return view('Site.request', compact(
            'products',
            'cities',
            'bloodTypes',
            'tracked',
            'trackedOffers',
            'preselectKind',
            'preselectType',
            'currentPatient',
            'hasSavedId',
            'hasSavedLetter'
        ));
    }

    public function liveOffers(Request $request, string $code): JsonResponse
    {
        $currentVer = $this->signalService->requestVersion($code);
        $clientVer = (string) $request->query('v', '');
        if ($clientVer !== '' && $clientVer === $currentVer) {
            return response()->json([
                'data' => ['changed' => false, 'v' => $currentVer],
                'message' => 'ok',
            ]);
        }

        $tracked = $this->requestRepository->findByCode($code);
        abort_if($tracked === null, 404);

        return response()->json([
            'data' => [
                'changed' => true,
                'v' => $currentVer,
                'status' => $tracked->status,
                'booking_code' => $tracked->booking?->code,
                'offers' => $this->offerPayloadService->formatOffersForPatient($tracked),
            ],
            'message' => 'ok',
        ]);
    }

    public function store(StoreBloodRequestRequest $request): JsonResponse
    {
        $currentUser = patient()->user();
        $activePatient = $currentUser instanceof Patient ? $currentUser : null;

        $result = $this->broadcastService->createRequest(
            $request->validated(),
            $activePatient,
            $request->file('letter_file'),
            $request->file('id_file')
        );

        $created = $result['request'];
        $codes = (array) $request->session()->get('guest_request_codes', []);
        $codes[] = $created->code;
        $request->session()->put('guest_request_codes', array_values(array_unique($codes)));
        $this->signalService->touchAllBanks();
        $this->signalService->touchRequest($created->code, $created->patient_id);

        return response()->json([
            'data' => [
                'code' => $created->code,
                'matched_count' => $result['matched_count'],
                'redirect' => route('site.request', ['code' => $created->code]),
            ],
            'message' => 'تم إرسال طلبك إلى ' . $result['matched_count'] . ' بنك دم مؤهل.',
        ]);
    }

    public function selectOffer(SelectRequestOfferRequest $request): JsonResponse
    {
        $offer = $this->offerRepository->findById((int) $request->validated('offer_id'));
        abort_if($offer === null, 404);

        $currentUser = patient()->user();
        $activePatient = $currentUser instanceof Patient ? $currentUser : null;
        $sessionCodes = (array) $request->session()->get('guest_request_codes', []);
        $selectedOptions = (array) ($request->validated('selected_options') ?? []);

        $booking = $this->broadcastService->selectOffer($offer, $activePatient, $sessionCodes, $selectedOptions);

        $bookCodes = (array) $request->session()->get('guest_booking_codes', []);
        $bookCodes[] = $booking->code;
        $request->session()->put('guest_booking_codes', array_values(array_unique($bookCodes)));
        $this->signalService->touchAllBanks();
        $this->signalService->touchRequest($offer->bloodRequest->code, $booking->patient_id);
        $this->signalService->touchBooking($booking->code, $booking->blood_bank_id, $booking->patient_id);

        return response()->json([
            'data' => ['booking_code' => $booking->code],
            'message' => 'تم اختيار العرض وتأكيد حجزك برقم ' . $booking->code,
        ]);
    }
}
