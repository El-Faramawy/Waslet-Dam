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
     */
    public function acceptOffer(BloodRequestOffer $offer, ?Patient $patient, array $sessionCodes): Booking
    {
        $bloodRequest = $offer->bloodRequest;
        $isOwner = ($patient !== null && $bloodRequest->patient_id === $patient->id)
            || in_array($bloodRequest->code, $sessionCodes, true);

        if (! $isOwner) {
            throw new BusinessException('غير مصرح لك باختيار هذا العرض.', 403);
        }

        if ($bloodRequest->status !== 'open' || $offer->status !== 'offered') {
            throw new BusinessException('هذا الطلب أو العرض لم يعد متاحاً.', 422);
        }

        return DB::transaction(function () use ($bloodRequest, $offer): Booking {
            $itemRows = $this->deductAndBuildBookingItems($bloodRequest, $offer);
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
            'tier_title' => 'عرض مقبول',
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
     * @return array<int, array<string, mixed>>
     */
    protected function deductAndBuildBookingItems(BloodRequest $bloodRequest, BloodRequestOffer $offer): array
    {
        $offerMap = collect($offer->item_offers ?? [])->keyBy('blood_product_id');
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
            $detail = (array) ($offerMap->get($item->blood_product_id) ?? []);
            $unitPrice = (int) ($detail['unit_price'] ?? $item->bloodProduct?->base_price ?? 0);
            $donors = (int) ($detail['donors_required'] ?? 0);

            $bookingItems[] = [
                'blood_product_id' => $item->blood_product_id,
                'blood_type' => $item->blood_type,
                'bags' => $item->bags,
                'tier_id' => $detail['tier_id'] ?? null,
                'tier_title' => $detail['tier_title'] ?? 'عرض البنك',
                'unit_price' => $unitPrice,
                'subtotal' => $unitPrice * $item->bags,
                'donors_required' => $donors,
                'donor_scope' => (string) ($detail['donor_scope'] ?? 'none'),
                'term_snapshot' => $detail['term'] ?? $offer->note,
            ];
        }

        return $bookingItems;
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
