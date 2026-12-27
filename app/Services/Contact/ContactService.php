<?php

declare(strict_types=1);

namespace App\Services\Contact;

use App\Models\BloodBank;
use App\Models\ContactMessage;
use App\Repositories\ContactMessageRepository;
use App\Services\Contact\DTO\ContactMessageDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\DataTables;

class ContactService
{
    public function __construct(protected ContactMessageRepository $messageRepository)
    {
    }

    public function getDataTable(): JsonResponse
    {
        $query = $this->messageRepository->getDataTableQuery();

        return DataTables::of($query)
            ->addColumn('checkbox', fn (ContactMessage $message): string => tableCheckbox($message->id))
            ->addColumn('ticket_code', fn (ContactMessage $message): string => e($message->code ?? '-'))
            ->addColumn('source_badge', fn (ContactMessage $message): string => $this->formatSourceBadge($message))
            ->addColumn('priority_badge', fn (ContactMessage $message): string => $this->formatPriorityBadge($message))
            ->editColumn('name', fn (ContactMessage $message): string => e($message->name))
            ->editColumn('subject', fn (ContactMessage $message): string => e($message->subject ?? '-'))
            ->editColumn('phone', fn (ContactMessage $message): string => $this->formatPhoneColumn($message))
            ->addColumn('city_name', fn (ContactMessage $message): string => e($message->city?->name ?? '-'))
            ->addColumn('read_status', fn (ContactMessage $message): string => $this->formatReadColumn($message))
            ->addColumn(
                'created_at_formatted',
                fn (ContactMessage $message): string => $message->created_at?->format('Y-m-d H:i') ?? '-'
            )
            ->addColumn('action', fn (ContactMessage $message): string => tableAction($message->id, true, true))
            ->escapeColumns([])
            ->make(true);
    }

    public function sendMessage(ContactMessageDTO $messageDto): ContactMessage
    {
        return $this->messageRepository->create($messageDto->toArray());
    }

    /**
     * @return Collection<int, ContactMessage>
     */
    public function getBankTickets(int $bankId): Collection
    {
        return $this->messageRepository->getByBank($bankId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createBankTicket(BloodBank $bank, array $data): ContactMessage
    {
        return $this->messageRepository->create([
            'code' => 'TKT-' . random_int(10000, 99999),
            'source' => 'bank',
            'blood_bank_id' => $bank->id,
            'city_id' => $bank->city_id,
            'name' => $bank->name,
            'phone' => $bank->phone,
            'email' => $bank->email,
            'subject' => (string) $data['subject'],
            'priority' => (string) $data['priority'],
            'message' => (string) $data['message'],
            'is_read' => false,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ContactMessage $message, array $data): bool
    {
        return $this->messageRepository->update($message, $data);
    }

    public function toggleRead(ContactMessage $message): bool
    {
        $newStatus = ! (bool) $message->is_read;

        $this->messageRepository->update($message, [
            'is_read' => $newStatus,
        ]);

        return $newStatus;
    }

    public function delete(ContactMessage $message): bool
    {
        return $this->messageRepository->delete($message);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteMultiple(array $ids): int
    {
        return $this->messageRepository->deleteMultiple($ids);
    }

    protected function formatSourceBadge(ContactMessage $message): string
    {
        if ($message->source === 'bank') {
            $bankName = e($message->bloodBank?->name ?? 'بنك دم');

            return '<span class="badge badge-info px-2 py-1">بنك دم</span>'
                . '<div class="small text-muted mt-1">' . $bankName . '</div>';
        }

        return '<span class="badge badge-light border px-2 py-1">عميل</span>';
    }

    protected function formatPriorityBadge(ContactMessage $message): string
    {
        if ($message->priority === 'urgent') {
            return '<span class="badge badge-danger px-2 py-1">عاجلة</span>';
        }

        return '<span class="badge badge-secondary px-2 py-1">عادية</span>';
    }

    protected function formatPhoneColumn(ContactMessage $message): string
    {
        $rawPhone = trim((string) $message->phone);
        if ($rawPhone === '') {
            return '-';
        }

        $waUrl = 'https://wa.me/' . whatsappNumber($rawPhone);
        $escapedPhone = e($rawPhone);

        return '<div class="d-flex flex-column align-items-start gap-1">'
            . '<span class="font-monospace font-weight-bold dir-ltr">' . $escapedPhone . '</span>'
            . '<div class="d-flex align-items-center gap-1 mt-1">'
            . '<a href="' . $waUrl . '" target="_blank" rel="noopener noreferrer"'
            . ' class="badge badge-success px-2 py-1" title="مراسلة عبر واتساب">'
            . '<i class="fa fa-whatsapp mr-1"></i> واتساب</a></div></div>';
    }

    protected function formatReadColumn(ContactMessage $message): string
    {
        if ($message->is_read) {
            return '<button type="button" class="btn btn-sm btn-outline-success toggle-read-btn"'
                . ' data-id="' . $message->id . '" data-toggle="tooltip" title="انقر للتحويل إلى جديدة">'
                . '<i class="fa fa-check-circle mr-1"></i> مقروءة</button>';
        }

        return '<button type="button" class="btn btn-sm btn-warning text-dark font-weight-bold'
            . ' toggle-read-btn shadow-sm" data-id="' . $message->id . '"'
            . ' data-toggle="tooltip" title="انقر لتحديد الرسالة كمقروءة">'
            . '<i class="fa fa-envelope mr-1"></i> تحديد كمقروءة</button>';
    }
}
