<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Http\Requests\Bank\BloodRequest\SendOfferRequest;
use App\Models\BloodBank;
use App\Models\BloodRequest;
use App\Services\BloodBank\BankOperationsService;
use App\Services\BloodRequest\RequestOfferPayloadService;
use App\Services\Notification\LiveSignalService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class BloodRequestController extends BankBaseController
{
    public function __construct(
        protected BankOperationsService $opsService,
        protected RequestOfferPayloadService $offerPayloadService,
        protected LiveSignalService $signalService
    ) {
    }

    public function index(): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $entries = $this->offerPayloadService->enrichBankEntries(
            $currentBank,
            $this->opsService->getIncomingRequests($currentBank)
        );
        $openRequestIds = $entries->filter(fn (array $entry): bool => $entry['state_key'] !== 'declined')
            ->map(fn (array $entry): int => (int) $entry['request']->id)
            ->sort()
            ->values()
            ->all();

        return view('Bank.requests', compact('currentBank', 'entries', 'openRequestIds'));
    }

    public function offer(SendOfferRequest $request, BloodRequest $bloodRequest): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $this->opsService->sendOffer($currentBank, $bloodRequest, $request->validated());
        $this->signalService->touchRequest($bloodRequest->code, $bloodRequest->patient_id);
        $this->signalService->touchBank($currentBank->id);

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
        $this->signalService->touchBank($currentBank->id);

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
        $this->signalService->touchRequest($bloodRequest->code, $bloodRequest->patient_id);
        $this->signalService->touchBank($currentBank->id);

        return response()->json([
            'data' => null,
            'message' => 'تم سحب العرض بنجاح.',
        ]);
    }
}
