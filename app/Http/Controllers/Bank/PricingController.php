<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Http\Requests\Bank\Pricing\UpdateBankPresetsRequest;
use App\Http\Requests\Bank\Pricing\UpdateBankTiersRequest;
use App\Http\Requests\Bank\Pricing\UpdateBankTypePricesRequest;
use App\Http\Requests\Bank\Pricing\UpdateBankTypeRulesRequest;
use App\Models\BloodBank;
use App\Services\BloodBank\BankPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PricingController extends BankBaseController
{
    public function __construct(protected BankPricingService $pricingService)
    {
    }

    public function index(): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $pricing = $this->pricingService->getPricingData($currentBank);

        return view('Bank.pricing', compact('currentBank', 'pricing'));
    }

    public function saveTiers(UpdateBankTiersRequest $request): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $data = $request->validated();
        $this->pricingService->saveTiers(
            $currentBank,
            (int) $data['blood_product_id'],
            (array) $data['tiers']
        );

        return response()->json([
            'data' => null,
            'message' => 'تم حفظ باقات التسعير بنجاح.',
        ]);
    }

    public function savePresets(UpdateBankPresetsRequest $request): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->pricingService->savePreset($currentBank, $request->validated());

        return response()->json([
            'data' => null,
            'message' => 'تم حفظ قالب الشروط بنجاح.',
        ]);
    }

    public function deletePreset(int $presetId): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->pricingService->deletePreset($currentBank, $presetId);

        return response()->json([
            'data' => null,
            'message' => 'تم حذف قالب الشروط.',
        ]);
    }

    public function saveTypeRules(UpdateBankTypeRulesRequest $request): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $data = $request->validated();
        $this->pricingService->saveTypeRules(
            $currentBank,
            (int) $data['blood_product_id'],
            (array) $data['rules']
        );

        return response()->json([
            'data' => null,
            'message' => 'تم حفظ شروط الفصائل بنجاح.',
        ]);
    }

    public function saveTypePrices(UpdateBankTypePricesRequest $request): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $data = $request->validated();
        $this->pricingService->saveTypePrices(
            $currentBank,
            (int) $data['blood_product_id'],
            (array) $data['prices']
        );

        return response()->json([
            'data' => null,
            'message' => 'تم حفظ مصفوفة أسعار الفصائل بنجاح.',
        ]);
    }
}
