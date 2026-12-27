<?php

declare(strict_types=1);

namespace App\Services\BloodBank;

use App\Models\BankNotification;
use App\Models\BloodBank;
use App\Models\Booking;
use App\Models\BookingItem;
use App\Models\Patient;
use App\Repositories\BookingRepository;
use App\Repositories\ChronicConditionRepository;
use App\Repositories\PatientRepository;
use Illuminate\Support\Collection;

class BankPortalViewService
{
    public function __construct(
        protected BookingRepository $bookingRepo,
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
}
