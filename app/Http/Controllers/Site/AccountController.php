<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Requests\Site\Account\UpdatePatientProfileRequest;
use App\Models\Patient;
use App\Repositories\BloodProductRepository;
use App\Repositories\BloodRequestRepository;
use App\Repositories\ChronicConditionRepository;
use App\Repositories\CityRepository;
use App\Services\BloodBank\BloodBankSearchService;
use App\Services\Patient\PatientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends SiteBaseController
{
    public function __construct(
        protected PatientService $patientService,
        protected CityRepository $cityRepository,
        protected BloodProductRepository $productRepository,
        protected ChronicConditionRepository $conditionRepository,
        protected BloodRequestRepository $requestRepository
    ) {
    }

    public function index(Request $request): View
    {
        $cities = $this->cityRepository->getAllActive();
        $products = $this->productRepository->getAllActive();
        $conditions = $this->conditionRepository->getAllActive();
        $bloodTypes = BloodBankSearchService::BLOOD_TYPES;
        $sessionCodes = (array) $request->session()->get('guest_request_codes', []);

        $accountData = null;
        $currentUser = patient()->user();
        if ($currentUser instanceof Patient) {
            $accountData = $this->patientService->getAccountOverview($currentUser, $sessionCodes);
        }

        $guestRequests = $accountData === null && $sessionCodes !== []
            ? $this->requestRepository->getByPatientOrCodes(null, $sessionCodes)
            : collect();

        return view('Site.account', compact(
            'cities',
            'products',
            'conditions',
            'bloodTypes',
            'accountData',
            'guestRequests'
        ));
    }

    public function updateProfile(UpdatePatientProfileRequest $request): JsonResponse
    {
        $currentUser = patient()->user();
        abort_unless($currentUser instanceof Patient, 401);

        $this->patientService->updateProfile($currentUser, $request->validated());

        return response()->json([
            'data' => null,
            'message' => 'تم تحديث بياناتك وحالتك الصحية بنجاح.',
        ]);
    }
}
