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
use App\Services\BloodBank\BloodBankSearchService;
use App\Services\BloodRequest\BroadcastRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BloodRequestController extends SiteBaseController
{
    public function __construct(
        protected BroadcastRequestService $broadcastService,
        protected BloodRequestRepository $requestRepository,
        protected BloodRequestOfferRepository $offerRepository,
        protected BloodProductRepository $productRepository,
        protected CityRepository $cityRepository
    ) {
    }

    public function index(Request $request): View
    {
        $products = $this->productRepository->getAllActive();
        $cities = $this->cityRepository->getAllActive();
        $bloodTypes = BloodBankSearchService::BLOOD_TYPES;
        $trackCode = (string) $request->query('code', '');
        $tracked = $trackCode !== '' ? $this->requestRepository->findByCode($trackCode) : null;
        $preselectKind = (string) $request->query('kind', 'blood');
        $preselectType = (string) $request->query('type', 'A+');
        $currentPatient = patient()->user();

        return view('Site.request', compact(
            'products',
            'cities',
            'bloodTypes',
            'tracked',
            'preselectKind',
            'preselectType',
            'currentPatient'
        ));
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

        $booking = $this->broadcastService->selectOffer($offer, $activePatient, $sessionCodes);

        return response()->json([
            'data' => ['booking_code' => $booking->code],
            'message' => 'تم اختيار العرض وتأكيد حجزك برقم ' . $booking->code,
        ]);
    }
}
