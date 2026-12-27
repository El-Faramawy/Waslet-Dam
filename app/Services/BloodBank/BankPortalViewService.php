<?php

declare(strict_types=1);

namespace App\Services\BloodBank;

use App\Models\BankNotification;
use App\Models\BloodBank;
use App\Models\BloodRequest;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Patient;
use App\Repositories\BloodRequestRepository;
use App\Repositories\BookingRepository;
use App\Repositories\ChronicConditionRepository;
use App\Repositories\PatientRepository;
use Illuminate\Support\Collection;

class BankPortalViewService
{
    public function __construct(
        protected BookingRepository $bookingRepo,
        protected BloodRequestRepository $requestRepo,
        protected PatientRepository $patientRepo,
        protected ChronicConditionRepository $conditionRepo
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getBookingsPageData(BloodBank $bank, string $status, string $source): array
    {
        $query = $this->bookingRepo->getBankDataTableQuery($bank->id);
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($source !== '') {
            $query->where('source', $source);
        }

        $bookings = $query->paginate(200)->withQueryString();
        $rows = $bookings->getCollection()
            ->map(fn (Booking $booking): array => $this->mapBookingRow($booking))
            ->values()
            ->all();

        return [
            'bookingRows' => $rows,
            'status' => $status,
            'source' => $source,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getPatientsPageData(BloodBank $bank, string $bloodType): array
    {
        $query = $this->patientRepo->getByBankQuery($bank->id);
        if ($bloodType !== '') {
            $query->where('blood_type', $bloodType);
        }

        $patients = $query->paginate(200)->withQueryString();
        $rows = $patients->getCollection()
            ->map(fn (Patient $patient): array => $this->mapPatientRow($patient))
            ->values();

        return [
            'patientRows' => $rows->all(),
            'kpis' => [
                'total_registered' => $rows->count(),
                'chronic_count' => $rows->filter(fn (array $row): bool => count($row['conditions']) > 0)->count(),
                'total_bags' => (int) $rows->sum('bags'),
                'total_amount' => (int) $rows->sum('amount'),
            ],
            'conditions' => $this->conditionRepo->getAllActive(),
            'bloodTypes' => BloodBankSearchService::BLOOD_TYPES,
            'bloodType' => $bloodType,
        ];
    }

    /**
     * @return array<int, array<int, int|string>>
     */
    public function getPatientsCsvRows(BloodBank $bank): array
    {
        return $this->patientRepo->getByBankQuery($bank->id)
            ->get()
            ->map(fn (Patient $patient): array => [
                $patient->name,
                $patient->phone,
                $patient->blood_type ?? '-',
                $patient->city?->name ?? '-',
                (int) ($patient->bank_bookings_count ?? 0),
                (int) ($patient->bank_total_bags ?? 0),
                (int) ($patient->bank_total_amount ?? 0),
            ])
            ->all();
    }

    /**
     * @param  Collection<int, Booking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    public function buildReportLogRows(Collection $bookings): array
    {
        return $bookings->map(fn (Booking $booking): array => [
            'code' => $booking->code,
            'patient_name' => $booking->patient_name,
            'phone' => $booking->phone,
            'is_registered' => $booking->patient_id !== null,
            'source' => $booking->source,
            'items_text' => $this->formatItemsText($booking),
            'product_ids' => $booking->items->pluck('blood_product_id')->unique()->values()->all(),
            'blood_types' => $booking->items->pluck('blood_type')->unique()->values()->all(),
            'total_bags' => (int) $booking->total_bags,
            'total_amount' => (int) $booking->total_amount,
            'status' => $booking->status,
            'created_at' => $booking->created_at?->format('Y-m-d H:i') ?? '-',
            'created_ts' => $booking->created_at?->timestamp ?? 0,
        ])->values()->all();
    }

    /**
     * @param  Collection<int, BankNotification>  $notifications
     * @return array<int, array<string, mixed>>
     */
    public function formatNotificationsPage(BloodBank $bank, Collection $notifications): array
    {
        $codes = $notifications->pluck('reference_code')
            ->filter(fn (mixed $code): bool => is_string($code) && $code !== '')
            ->unique()
            ->values()
            ->all();

        $bookings = $this->bookingRepo->getByCodesForBank($bank->id, $codes)->keyBy('code');
        $requests = $this->requestRepo->getByCodes($codes)->keyBy('code');

        return $notifications->map(function (BankNotification $notif) use ($bookings, $requests): array {
            $base = $this->formatNotification($notif);
            $code = (string) ($notif->reference_code ?? '');
            $detail = null;

            if ($code !== '' && $bookings->has($code)) {
                $detail = $this->buildBookingNotifDetail($bookings->get($code));
            }
            if ($detail === null && $code !== '' && $requests->has($code)) {
                $detail = $this->buildRequestNotifDetail($requests->get($code));
            }

            $base['detail'] = $detail;

            return $base;
        })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function formatNotification(BankNotification $notification): array
    {
        $type = (string) $notification->type;

        return [
            'id' => $notification->id,
            'type' => $type,
            'title' => $notification->title,
            'message' => $notification->message,
            'is_unread' => $notification->read_at === null,
            'time_ago' => $notification->created_at?->diffForHumans() ?? '',
            'route' => match ($type) {
                'new_request' => route('bank.requests'),
                'contact_ack' => route('bank.contact'),
                default => route('bank.bookings'),
            },
            'icon' => match ($type) {
                'new_request' => 'bi-broadcast',
                'offer_accepted', 'selected' => 'bi-check2-circle',
                'new_booking' => 'bi-calendar2-plus',
                'booking_done' => 'bi-star-half',
                default => 'bi-bell-fill',
            },
            'ic_class' => match ($type) {
                'offer_accepted', 'selected' => 'selected',
                'new_booking' => 'new_booking',
                'booking_done' => 'booking_done',
                default => '',
            },
        ];
    }

    public function formatCoverageLabel(?BloodBank $bank): string
    {
        if ($bank === null) {
            return 'المحافظة';
        }

        if ($bank->coverage_mode === 'radius') {
            return 'نطاق ' . (int) ($bank->radius_km ?: 100) . ' كم';
        }

        $covered = $bank->coveredCities;
        if ($covered->isEmpty()) {
            return $bank->city?->name ?? 'المحافظة';
        }

        $names = $covered->pluck('name')->take(2)->implode('، ');
        $extra = $covered->count() > 2 ? ' +' . ($covered->count() - 2) : '';

        return $names . $extra;
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapBookingRow(Booking $booking): array
    {
        $ratingMeta = $this->resolveBankRatingMeta($booking);

        return [
            'id' => $booking->id,
            'code' => $booking->code,
            'source' => $booking->source,
            'patient_name' => $booking->patient_name,
            'phone' => $booking->phone,
            'hospital' => $booking->hospital ?? '-',
            'items_text' => $this->formatItemsText($booking),
            'total_bags' => (int) $booking->total_bags,
            'donors_required' => (int) $booking->donors_required,
            'total_amount' => (int) $booking->total_amount,
            'status' => $booking->status,
            'created_at' => $booking->created_at?->format('Y-m-d H:i') ?? '-',
            'created_ts' => $booking->created_at?->timestamp ?? 0,
            'letter_url' => $booking->letterDocument ? get_file($booking->letterDocument->path) : '',
            'letter_name' => $booking->letterDocument?->original_name ?? '',
            'id_url' => $booking->idDocument ? get_file($booking->idDocument->path) : '',
            'id_name' => $booking->idDocument?->original_name ?? '',
            'rating_state' => $ratingMeta['state'],
            'peer_score' => $ratingMeta['peer_score'],
        ];
    }

    /**
     * @return array{state: string, peer_score: int}
     */
    protected function resolveBankRatingMeta(Booking $booking): array
    {
        if ($booking->status !== 'done' || $booking->completed_at === null) {
            return ['state' => 'none', 'peer_score' => 0];
        }

        $unlockAt = $booking->completed_at->copy()->addHours(24);
        $myRating = $booking->ratings->firstWhere('rater_type', 'bank');
        $peerRating = $booking->ratings->firstWhere('rater_type', 'patient');

        if (now()->lt($unlockAt)) {
            return ['state' => $myRating === null ? 'can_rate' : 'locked', 'peer_score' => 0];
        }

        return [
            'state' => $peerRating !== null ? 'revealed' : 'closed',
            'peer_score' => (int) ($peerRating?->score ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function mapPatientRow(Patient $patient): array
    {
        return [
            'id' => $patient->id,
            'name' => $patient->name,
            'phone' => $patient->phone,
            'blood_type' => $patient->blood_type ?? '-',
            'city' => $patient->city?->name ?? '-',
            'conditions' => $patient->chronicConditions->pluck('label')->values()->all(),
            'condition_ids' => $patient->chronicConditions->pluck('id')->values()->all(),
            'orders' => (int) ($patient->bank_bookings_count ?? 0),
            'bags' => (int) ($patient->bank_total_bags ?? 0),
            'amount' => (int) ($patient->bank_total_amount ?? 0),
        ];
    }

    protected function formatItemsText(Booking $booking): string
    {
        return $booking->items->map(
            fn (BookingItem $item): string => $item->bags . '× ' . ($item->bloodProduct?->short_label ?? '') . ' ' . $item->blood_type
        )->implode('، ');
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildBookingNotifDetail(Booking $booking): array
    {
        $statusMeta = $this->bookingStatusMeta((string) $booking->status);
        $items = [];
        foreach ($booking->items as $item) {
            $items[] = [
                'product' => $item->bloodProduct?->short_label ?? 'مشتق',
                'blood_type' => $item->blood_type,
                'bags' => (int) $item->bags,
                'tier_title' => $item->tier_title ?: 'السعر الأساسي',
                'unit_price' => (int) $item->unit_price,
                'subtotal' => (int) $item->subtotal,
            ];
        }

        return [
            'kind' => 'booking',
            'kind_label' => 'تفاصيل الحجز',
            'code' => $booking->code,
            'status_label' => $statusMeta['label'],
            'status_class' => $statusMeta['class'],
            'source_label' => $booking->source === 'request' ? 'طلب موحّد (أوبر)' : 'حجز مباشر',
            'patient_name' => $booking->patient_name,
            'phone' => $booking->phone,
            'hospital' => $booking->hospital ?: 'غير محدد',
            'city' => $booking->city?->name ?? 'غير محدد',
            'notes' => (string) ($booking->notes ?? ''),
            'items' => $items,
            'items_text' => $this->formatItemsText($booking),
            'total_bags' => (int) $booking->total_bags,
            'donors_required' => (int) $booking->donors_required,
            'total_amount' => (int) $booking->total_amount,
            'created_at' => $booking->created_at?->format('Y-m-d H:i') ?? '-',
            'letter_url' => $booking->letterDocument ? get_file($booking->letterDocument->path) : '',
            'id_url' => $booking->idDocument ? get_file($booking->idDocument->path) : '',
            'manage_url' => route('bank.bookings'),
            'manage_label' => 'إدارة في صفحة الحجوزات',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildRequestNotifDetail(BloodRequest $bloodRequest): array
    {
        $items = [];
        $parts = [];
        $totalBags = 0;

        foreach ($bloodRequest->items as $item) {
            $label = $item->bloodProduct?->short_label ?? 'مشتق';
            $bags = (int) $item->bags;
            $totalBags += $bags;
            $parts[] = $bags . '× ' . $label . ' ' . $item->blood_type;
            $items[] = [
                'product' => $label,
                'blood_type' => $item->blood_type,
                'bags' => $bags,
                'tier_title' => 'طلب مفتوح (بانتظار العرض)',
                'unit_price' => 0,
                'subtotal' => 0,
            ];
        }

        $statusLabel = match ($bloodRequest->status) {
            'open' => 'مفتوح للعروض',
            'accepted' => 'تم القبول',
            'cancelled' => 'ملغي',
            default => (string) $bloodRequest->status,
        };
        $statusClass = match ($bloodRequest->status) {
            'open' => 'bg-warning text-dark',
            'accepted' => 'bg-success text-white',
            'cancelled' => 'bg-danger text-white',
            default => 'bg-secondary text-white',
        };

        return [
            'kind' => 'request',
            'kind_label' => 'تفاصيل الطلب الموحّد',
            'code' => $bloodRequest->code,
            'status_label' => $statusLabel,
            'status_class' => $statusClass,
            'source_label' => $bloodRequest->urgency === 'urgent' ? 'طلب عاجل (أوبر)' : 'طلب موحّد (أوبر)',
            'patient_name' => $bloodRequest->patient_name,
            'phone' => $this->maskNotifPhone((string) $bloodRequest->phone),
            'hospital' => $bloodRequest->hospital ?: 'غير محدد',
            'city' => $bloodRequest->city?->name ?? 'غير محدد',
            'notes' => (string) ($bloodRequest->notes ?? ''),
            'items' => $items,
            'items_text' => implode('، ', $parts),
            'total_bags' => $totalBags,
            'donors_required' => 0,
            'total_amount' => 0,
            'created_at' => $bloodRequest->created_at?->format('Y-m-d H:i') ?? '-',
            'letter_url' => $bloodRequest->letterDocument ? get_file($bloodRequest->letterDocument->path) : '',
            'id_url' => $bloodRequest->idDocument ? get_file($bloodRequest->idDocument->path) : '',
            'manage_url' => route('bank.requests'),
            'manage_label' => 'الانتقال للطلبات الجديدة',
        ];
    }

    /**
     * @return array{label: string, class: string}
     */
    protected function bookingStatusMeta(string $status): array
    {
        return match ($status) {
            'pending' => ['label' => 'قيد الانتظار', 'class' => 'bg-warning text-dark'],
            'accepted' => ['label' => 'مقبول', 'class' => 'bg-info text-white'],
            'done' => ['label' => 'تم التسليم', 'class' => 'bg-success text-white'],
            'cancelled' => ['label' => 'ملغي', 'class' => 'bg-danger text-white'],
            default => ['label' => $status, 'class' => 'bg-secondary text-white'],
        };
    }

    protected function maskNotifPhone(string $phone): string
    {
        $clean = trim($phone);
        if (strlen($clean) < 7) {
            return '***';
        }

        return substr($clean, 0, 4) . '****' . substr($clean, -2);
    }
}
