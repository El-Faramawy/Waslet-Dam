<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Http\Requests\Bank\Inventory\BatchStockRequest;
use App\Http\Requests\Bank\Inventory\UpdateStockRequest;
use App\Models\BloodBank;
use App\Services\BloodBank\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class InventoryController extends BankBaseController
{
    public function __construct(protected InventoryService $inventoryService)
    {
    }

    public function index(): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $overview = $this->inventoryService->getOverview($currentBank);

        return view('Bank.inventory', compact('currentBank', 'overview'));
    }

    public function update(UpdateStockRequest $request): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $data = $request->validated();
        $newQty = $this->inventoryService->setQuantity(
            $currentBank,
            (int) $data['blood_product_id'],
            (string) $data['blood_type'],
            (int) $data['quantity']
        );

        return response()->json([
            'data' => ['quantity' => $newQty],
            'message' => 'تم تحديث الرصيد بنجاح.',
        ]);
    }

    public function batch(BatchStockRequest $request): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $data = $request->validated();
        $newQty = $this->inventoryService->applyBatch(
            $currentBank,
            (int) $data['blood_product_id'],
            (string) $data['blood_type'],
            (int) $data['amount'],
            (string) $data['mode']
        );

        return response()->json([
            'data' => ['quantity' => $newQty],
            'message' => 'تم تحديث الدفعة وتسجيل الحركة بنجاح.',
        ]);
    }
}
