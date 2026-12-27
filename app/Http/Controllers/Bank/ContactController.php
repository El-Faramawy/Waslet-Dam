<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Http\Requests\Bank\Contact\StoreBankTicketRequest;
use App\Models\BloodBank;
use App\Services\Contact\ContactService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ContactController extends BankBaseController
{
    public function __construct(protected ContactService $contactService)
    {
    }

    public function index(): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $tickets = $this->contactService->getBankTickets($currentBank->id);

        return view('Bank.contact', compact('currentBank', 'tickets'));
    }

    public function store(StoreBankTicketRequest $request): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $ticket = $this->contactService->createBankTicket($currentBank, $request->validated());

        return response()->json([
            'data' => ['code' => $ticket->code],
            'message' => 'تم إرسال تذكرة الدعم برقم ' . $ticket->code,
        ]);
    }
}
