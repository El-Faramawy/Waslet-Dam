<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Http\Requests\Bank\BloodRequest\SendOfferRequest;
use App\Models\BloodBank;
use App\Models\BloodRequest;
use App\Services\BloodBank\BankOperationsService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class BloodRequestController extends BankBaseController
{
    public function __construct(protected BankOperationsService $opsService)
    {
    }

    public function index(): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $entries = $this->opsService->getIncomingRequests($currentBank);

        return view('Bank.requests', compact('currentBank', 'entries'));
    }

    public function offer(SendOfferRequest $request, BloodRequest $bloodRequest): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->opsService->sendOffer($currentBank, $bloodRequest, $request->validated());

        return response()->json([
            'data' => null,
            'message' => 'تم إرسال عرض القبول للمريض بنجاح.',
        ]);
    }

    public function decline(BloodRequest $bloodRequest): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->opsService->setOfferState($currentBank, $bloodRequest, 'declined');

        return response()->json([
            'data' => null,
            'message' => 'تم الاعتذار عن الطلب.',
        ]);
    }

    public function withdraw(BloodRequest $bloodRequest): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->opsService->setOfferState($currentBank, $bloodRequest, 'withdrawn');

        return response()->json([
            'data' => null,
            'message' => 'تم سحب العرض بنجاح.',
        ]);
    }
}
