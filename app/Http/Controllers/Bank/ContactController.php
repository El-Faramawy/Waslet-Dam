<?php

declare(strict_types=1);

namespace App\Http\Controllers\Bank;

use App\Http\Requests\Bank\Contact\StoreBankTicketRequest;
use App\Models\BloodBank;
use App\Repositories\ContactMessageRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ContactController extends BankBaseController
{
    public function __construct(protected ContactMessageRepository $messageRepository)
    {
    }

    public function index(): View
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $tickets = $this->messageRepository->getByBank($currentBank->id);

        return view('Bank.contact', compact('currentBank', 'tickets'));
    }

    public function store(StoreBankTicketRequest $request): JsonResponse
    {
        $currentBank = bank()->user();
        abort_unless($currentBank instanceof BloodBank, 401);

        $data = $request->validated();
        $ticket = $this->messageRepository->create([
            'code' => 'TKT-' . random_int(10000, 99999),
            'source' => 'bank',
            'blood_bank_id' => $currentBank->id,
            'city_id' => $currentBank->city_id,
            'name' => $currentBank->name,
            'phone' => $currentBank->phone,
            'email' => $currentBank->email,
            'subject' => (string) $data['subject'],
            'priority' => (string) $data['priority'],
            'message' => (string) $data['message'],
            'is_read' => false,
        ]);

        return response()->json([
            'data' => ['code' => $ticket->code],
            'message' => 'تم إرسال تذكرة الدعم برقم ' . $ticket->code,
        ]);
    }
}
