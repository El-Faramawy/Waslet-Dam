<?php

declare(strict_types=1);

namespace App\Services\BloodRequest;

use App\Exceptions\BusinessException;
use App\Models\BloodRequest;
use App\Models\BloodRequestOffer;
use App\Models\Booking;
use App\Models\Patient;
use App\Repositories\BankNotificationRepository;
use App\Repositories\BloodRequestOfferRepository;
use App\Repositories\BloodRequestRepository;
use App\Repositories\BloodStockRepository;
use App\Repositories\BookingRepository;
use App\Repositories\PatientNotificationRepository;
use Illuminate\Support\Facades\DB;

class OfferAcceptanceService
{
    public function __construct(
        protected BloodStockRepository $stockRepository,
        protected BloodRequestRepository $requestRepository,
        protected BloodRequestOfferRepository $offerRepository,
        protected BookingRepository $bookingRepository,
        protected BankNotificationRepository $bankNotifRepo,
        protected PatientNotificationRepository $patientNotifRepo
    ) {
    }

    /**
     * @param  array<int, string>  $sessionCodes
     * @param  array<int|string, int>  $selectedOptions
     */
    public function acceptOffer(
        BloodRequestOffer $offer,
        ?Patient $patient,
        array $sessionCodes,
        array $selectedOptions = []
    ): Booking {
        $bloodRequest = $offer->bloodRequest;
        $isOwner = ($patient !== null && $bloodRequest->patient_id === $patient->id)
            || in_array($bloodRequest->code, $sessionCodes, true);

        if (! $isOwner) {
            throw new BusinessException('غير مصرح لك باختيار هذا العرض.', 403);
        }

        if ($bloodRequest->status !== 'open' || $offer->status !== 'offered') {
            throw new BusinessException('هذا الطلب أو العرض لم يعد متاحاً.', 422);
        }

        return DB::transaction(function () use ($bloodRequest, $offer, $selectedOptions): Booking {
            $itemRows = $this->deductAndBuildBookingItems($bloodRequest, $offer, $selectedOptions);
            $booking = $this->createAcceptedBooking($bloodRequest, $offer, $itemRows);

            $this->offerRepository->update($offer, ['status' => 'selected']);
            $this->offerRepository->markOthersNotSelected($bloodRequest->id, $offer->id);
            $this->requestRepository->update($bloodRequest, [
                'status' => 'matched',
                'selected_bank_id' => $offer->blood_bank_id,
            ]);

            $this->sendAcceptanceNotifications($bloodRequest, $offer, $booking);

            return $booking;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $itemRows
     */
    protected function createAcceptedBooking(
        BloodRequest $bloodRequest,
        BloodRequestOffer $offer,
        array $itemRows
    ): Booking {
        $totalBags = array_sum(array_column($itemRows, 'bags'));
        $totalAmount = array_sum(array_column($itemRows, 'subtotal'));
        $totalDonors = array_sum(array_column($itemRows, 'donors_required'));

        $uniqueTitles = array_values(array_unique(array_filter(array_column($itemRows, 'tier_title'))));
        $tierSummary = count($uniqueTitles) === 1 ? (string) $uniqueTitles[0] : 'عرض مقبول (مختلط)';

        $booking = $this->bookingRepository->create([
            'code' => 'WD-' . random_int(10000, 99999),
            'blood_bank_id' => $offer->blood_bank_id,
            'patient_id' => $bloodRequest->patient_id,
            'blood_request_id' => $bloodRequest->id,
            'city_id' => $bloodRequest->city_id,
            'source' => 'request',
            'patient_name' => $bloodRequest->patient_name,
            'phone' => $bloodRequest->phone,
            'hospital' => $bloodRequest->hospital,
            'total_bags' => $totalBags,
            'total_amount' => $totalAmount,
            'donors_required' => $totalDonors,
            'tier_title' => $tierSummary,
            'donor_summary' => $totalDonors > 0 ? $totalDonors . ' متبرع مطلوب' : 'بدون متبرعين',
            'status' => 'accepted',
            'letter_document_id' => $bloodRequest->letter_document_id,
            'id_document_id' => $bloodRequest->id_document_id,
            'accepted_at' => now(),
        ]);

        $this->bookingRepository->createItems($booking, $itemRows);

        return $booking;
    }

    /**
     * @param  array<int|string, int>  $selectedOptions
     * @return array<int, array<string, mixed>>
     */
    protected function deductAndBuildBookingItems(
        BloodRequest $bloodRequest,
        BloodRequestOffer $offer,
        array $selectedOptions
    ): array {
        $offerItems = collect($offer->item_offers ?? []);
        $bookingItems = [];

        foreach ($bloodRequest->items as $item) {
            $stock = $this->stockRepository->findForUpdate(
                $offer->blood_bank_id,
                $item->blood_product_id,
                $item->blood_type
            );

            if ($stock === null || $stock->quantity < $item->bags) {
                throw new BusinessException('عذراً، لم يعد الرصيد كافياً لدى هذا البنك.', 422);
            }

            $this->stockRepository->decrement($stock, $item->bags);
            $matched = (array) ($offerItems->first(
                fn (array $row): bool => (int) ($row['request_item_id'] ?? 0) === $item->id
                    || ((int) ($row['blood_product_id'] ?? 0) === $item->blood_product_id
                        && (string) ($row['blood_type'] ?? '') === $item->blood_type)
            ) ?? []);

            $chosen = $this->resolveSelectedOption(
                $matched,
                (int) ($selectedOptions[$item->id] ?? $selectedOptions[(string) $item->id] ?? 0),
                (int) ($item->bloodProduct?->base_price ?? 0)
            );
            $unitPrice = (int) $chosen['price_per_bag'];
            $donors = (int) $chosen['donors_per_bag'] * (int) $item->bags;

            $bookingItems[] = [
                'blood_product_id' => $item->blood_product_id,
                'blood_type' => $item->blood_type,
                'bags' => $item->bags,
                'tier_id' => $chosen['tier_id'],
                'tier_title' => $chosen['title'],
                'unit_price' => $unitPrice,
                'subtotal' => $unitPrice * (int) $item->bags,
                'donors_required' => $donors,
                'donor_scope' => $chosen['donor_scope'],
                'term_snapshot' => (string) ($matched['term_text'] ?? $matched['term'] ?? $offer->note ?? ''),
            ];
        }

        return $bookingItems;
    }

    /**
     * @param  array<string, mixed>  $matched
     * @return array{tier_id: int|null, title: string, price_per_bag: int, donors_per_bag: int, donor_scope: string}
     */
    protected function resolveSelectedOption(array $matched, int $chosenIdx, int $fallbackBasePrice): array
    {
        $options = isset($matched['options']) && is_array($matched['options']) ? array_values($matched['options']) : [];
        if ($options !== []) {
            $pick = $options[$chosenIdx] ?? $options[0];

            return [
                'tier_id' => isset($pick['tier_id']) && $pick['tier_id'] !== '' ? (int) $pick['tier_id'] : null,
                'title' => (string) ($pick['title'] ?? 'عرض البنك'),
                'price_per_bag' => max(0, (int) ($pick['price_per_bag'] ?? 0)),
                'donors_per_bag' => max(0, (int) ($pick['donors_per_bag'] ?? 0)),
                'donor_scope' => (string) ($pick['donor_scope'] ?? 'none'),
            ];
        }

        return [
            'tier_id' => isset($matched['tier_id']) && $matched['tier_id'] !== '' ? (int) $matched['tier_id'] : null,
            'title' => (string) ($matched['tier_title'] ?? 'عرض البنك'),
            'price_per_bag' => max(0, (int) ($matched['unit_price'] ?? $fallbackBasePrice)),
            'donors_per_bag' => max(0, (int) ($matched['donors_required'] ?? 0)),
            'donor_scope' => (string) ($matched['donor_scope'] ?? 'none'),
        ];
    }

    protected function sendAcceptanceNotifications(
        BloodRequest $bloodRequest,
        BloodRequestOffer $offer,
        Booking $booking
    ): void {
        $this->bankNotifRepo->create([
            'blood_bank_id' => $offer->blood_bank_id,
            'type' => 'offer_accepted',
            'reference_code' => $booking->code,
            'title' => 'تم قبول عرضك #' . $bloodRequest->code,
            'message' => 'اختار المريض عرضك وتحوّل الطلب إلى حجز مؤكد #' . $booking->code,
        ]);

        if ($bloodRequest->patient_id !== null) {
            $this->patientNotifRepo->create([
                'patient_id' => $bloodRequest->patient_id,
                'blood_request_id' => $bloodRequest->id,
                'booking_id' => $booking->id,
                'type' => 'booking_confirmed',
                'reference_code' => $booking->code,
                'title' => 'تم تأكيد حجزك #' . $booking->code,
                'message' => 'تم تأكيد طلبك مع ' . ($offer->bloodBank?->name ?? 'بنك الدم') . '.',
            ]);
        }
    }
}
