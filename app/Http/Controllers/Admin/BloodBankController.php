<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\BloodBank\StoreBloodBankRequest;
use App\Http\Requests\Admin\BloodBank\UpdateBloodBankRequest;
use App\Http\Requests\Admin\Common\MultiDeleteRequest;
use App\Models\BloodBank;
use App\Services\BloodBank\BloodBankService;
use App\Services\City\CityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BloodBankController extends AdminBaseController
{
    public function __construct(
        protected BloodBankService $bankService,
        protected CityService $cityService
    ) {
    }

    public function index(Request $request): View|JsonResponse
    {
        if ($request->ajax()) {
            return $this->bankService->getDataTable();
        }

        return view('Admin.BloodBank.index');
    }

    public function create(): View
    {
        $cities = $this->cityService->getCities();

        return view('Admin.BloodBank.parts.create', compact('cities'));
    }

    public function store(StoreBloodBankRequest $request): JsonResponse
    {
        $this->bankService->store($request->validated());

        return response()->json(['message' => __('messages.general.created_success')]);
    }

    public function edit(BloodBank $bloodBank): View
    {
        $cities = $this->cityService->getCities();

        return view('Admin.BloodBank.parts.edit', ['bank' => $bloodBank, 'cities' => $cities]);
    }

    public function update(UpdateBloodBankRequest $request, BloodBank $bloodBank): JsonResponse
    {
        $this->bankService->update($bloodBank, $request->validated());

        return response()->json(['message' => __('messages.general.updated_success')]);
    }

    public function toggleActive(BloodBank $bloodBank): JsonResponse
    {
        $isActive = $this->bankService->toggleActive($bloodBank);

        return response()->json([
            'data' => ['is_active' => $isActive],
            'message' => __('messages.general.updated_success'),
        ]);
    }

    public function toggleVerified(BloodBank $bloodBank): JsonResponse
    {
        $isVerified = $this->bankService->toggleVerified($bloodBank);

        return response()->json([
            'data' => ['is_verified' => $isVerified],
            'message' => __('messages.general.updated_success'),
        ]);
    }

    public function destroy(BloodBank $bloodBank): JsonResponse
    {
        $this->bankService->delete($bloodBank);

        return response()->json(['message' => __('messages.general.deleted_success')]);
    }

    public function multiDelete(MultiDeleteRequest $request): JsonResponse
    {
        $this->bankService->deleteMultiple($request->validated('ids'));

        return response()->json(['message' => __('messages.general.deleted_success')]);
    }
}
