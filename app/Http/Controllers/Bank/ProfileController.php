<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Http\Requests\Bank\Profile\UpdateBankCoverageRequest;
use App\Http\Requests\Bank\Profile\UpdateBankProfileRequest;
use App\Models\BloodBank;
use App\Repositories\CityRepository;
use App\Services\BloodBank\BankProfileService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ProfileController extends BankBaseController
{
    public function __construct(
        protected BankProfileService $profileService,
        protected CityRepository $cityRepository
    ) {
    }

    public function index(): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $currentBank->load(['city', 'coveredCities']);
        $cities = $this->cityRepository->getAllActive();
        $coveredIds = $currentBank->coveredCities->pluck('id')->all();
        $isRadius = $currentBank->coverage_mode === 'radius';

        return view('Bank.profile', compact('currentBank', 'cities', 'coveredIds', 'isRadius'));
    }

    public function updateInfo(UpdateBankProfileRequest $request): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->profileService->updateProfile($currentBank, $request->validated());

        return response()->json([
            'data' => null,
            'message' => 'تم تحديث بيانات بنك الدم بنجاح.',
        ]);
    }

    public function updateCoverage(UpdateBankCoverageRequest $request): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->profileService->updateCoverage($currentBank, $request->validated());

        return response()->json([
            'data' => null,
            'message' => 'تم تحديث نطاق استقبال الطلبات بنجاح.',
        ]);
    }
}
