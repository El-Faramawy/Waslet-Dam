<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\BloodBank;
use App\Models\Booking;
use App\Repositories\BloodBankRepository;
use App\Repositories\BookingRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\DataTables;

class BookingMonitorService
{
    public function __construct(
        protected BookingRepository $bookingRepo,
        protected BloodBankRepository $bankRepo
    ) {
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getDataTable(array $filters = []): JsonResponse
    {
        $query = $this->bookingRepo->getAdminDataTableQuery($filters);

        return DataTables::of($query)
            ->editColumn(
                'code',
                fn (Booking $booking): string => '<span class="font-monospace font-weight-bold text-primary">'
                    . e($booking->code) . '</span>'
            )
            ->addColumn('bank_name', fn (Booking $booking): string => e($booking->bloodBank?->name ?? '-'))
            ->editColumn('patient_name', fn (Booking $booking): string => e($booking->patient_name))
            ->editColumn('source', fn (Booking $booking): string => $this->formatSource($booking->source))
            ->editColumn('total_amount', fn (Booking $booking): string => number_format($booking->total_amount) . ' ج.م')
            ->addColumn('status_badge', fn (Booking $booking): string => $this->formatStatus($booking->status))
            ->addColumn(
                'created_formatted',
                fn (Booking $booking): string => $booking->created_at?->format('Y-m-d H:i') ?? '-'
            )
            ->addColumn('action', fn (Booking $booking): string => tableAction($booking->id, false, false, true))
            ->escapeColumns([])
            ->make(true);
    }

    public function findBookingDetails(int $id): ?Booking
    {
        return $this->bookingRepo->findById($id);
    }

    /**
     * @return Collection<int, BloodBank>
     */
    public function getActiveBanks(): Collection
    {
        return $this->bankRepo->getActiveList();
    }

    protected function formatSource(string $source): string
    {
        if ($source === 'request') {
            return '<span class="badge badge-primary px-2 py-1">طلب موحّد</span>';
        }

        return '<span class="badge badge-light border px-2 py-1">حجز مباشر</span>';
    }

    protected function formatStatus(string $status): string
    {
        return match ($status) {
            'pending' => '<span class="badge badge-warning px-2 py-1">قيد الانتظار</span>',
            'accepted' => '<span class="badge badge-info px-2 py-1">مقبول</span>',
            'done' => '<span class="badge badge-success px-2 py-1">مكتمل</span>',
            'cancelled' => '<span class="badge badge-danger px-2 py-1">ملغي</span>',
            default => '<span class="badge badge-secondary px-2 py-1">' . e($status) . '</span>',
        };
    }
}
