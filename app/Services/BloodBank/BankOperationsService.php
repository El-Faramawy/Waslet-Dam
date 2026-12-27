<?php

declare(strict_types=1);

namespace App\Services\BloodBank;

use App\Exceptions\BusinessException;
use App\Models\BloodBank;
use App\Models\BloodRequest;
use App\Models\Booking;
use App\Repositories\BloodBankRepository;
use App\Repositories\BloodRequestOfferRepository;
use App\Repositories\BloodRequestRepository;
use App\Repositories\BloodStockRepository;
use App\Repositories\BookingRepository;
use App\Repositories\PatientNotificationRepository;
use App\Services\BloodRequest\RequestMatcherService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BankOperationsService
{
    public function __construct(
        protected BloodBankRepository $bankRepository,
        protected BloodRequestRepository $requestRepository,
        protected BloodRequestOfferRepository $offerRepository,
        protected BookingRepository $bookingRepository,
        protected BloodStockRepository $stockRepository,
        protected PatientNotificationRepository $patientNotifRepo,
        protected RequestMatcherService $matcherService
    ) {
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getIncomingRequests(BloodBank $bank): Collection
    {
        $loadedBank = $this->bankRepository->findWithRelations($bank->id) ?? $bank;
        $openRequests = $this->requestRepository->getOpenWithRelations();

        return $openRequests->filter(function (BloodRequest $req) use ($loadedBank): bool {
            $items = [];
            foreach ($req->items as $item) {
                $items[] = [
                    'blood_product_id' => $item->blood_product_id,
                    'blood_type' => $item->blood_type,
                    'bags' => $item->bags,
                ];
            }

            return $this->matcherService->matchesBank($loadedBank, $items, $req->city_id, $req->lat, $req->lng);
        })->map(function (BloodRequest $req) use ($loadedBank): array {
            $myOffer = $req->offers->firstWhere('blood_bank_id', $loadedBank->id);
            $letterUrl = $req->letterDocument ? get_file($req->letterDocument->path) : '';
            $idUrl = $req->idDocument ? get_file($req->idDocument->path) : '';

            return [
                'request' => $req,
                'my_offer' => $myOffer,
                'state_key' => ($myOffer === null || $myOffer->status === 'withdrawn') ? 'new' : $myOffer->status,
                'letter_url' => $letterUrl,
                'id_url' => $idUrl,
                'has_docs' => $letterUrl !== '' || $idUrl !== '',
                'masked_phone' => $this->maskPhone($req->phone),
            ];
        })->values();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function sendOffer(BloodBank $bank, BloodRequest $bloodRequest, array $data): void
    {
        if ($bloodRequest->status !== 'open') {
            throw new BusinessException('هذا الطلب لم يعد متاحاً لاستقبال عروض.', 422);
        }

        $this->offerRepository->upsertOffer($bloodRequest->id, $bank->id, [
            'status' => 'offered',
            'eta_minutes' => (int) ($data['eta_minutes'] ?? 30),
            'note' => $data['note'] ?? null,
            'item_offers' => $data['item_offers'] ?? [],
        ]);

        if ($bloodRequest->patient_id !== null) {
            $this->patientNotifRepo->create([
                'patient_id' => $bloodRequest->patient_id,
                'blood_request_id' => $bloodRequest->id,
                'type' => 'new_offer',
                'reference_code' => $bloodRequest->code,
                'title' => 'عرض قبول جديد على طلبك #' . $bloodRequest->code,
                'message' => 'أرسل ' . $bank->name . ' عرض قبول لطلبك.',
            ]);
        }
    }

    public function setOfferState(BloodBank $bank, BloodRequest $bloodRequest, string $state): void
    {
        $this->offerRepository->upsertOffer($bloodRequest->id, $bank->id, [
            'status' => $state,
        ]);
    }

    public function transitionBooking(BloodBank $bank, Booking $booking, string $targetStatus): Booking
    {
        if ($booking->blood_bank_id !== $bank->id) {
            throw new BusinessException('غير مصرح لك بتعديل هذا الحجز.', 403);
        }

        if (in_array($booking->status, ['done', 'cancelled'], true)) {
            throw new BusinessException('لا يمكن تعديل حالة حجز مكتمل أو ملغي.', 422);
        }

        return DB::transaction(function () use ($booking, $targetStatus): Booking {
            $updates = ['status' => $targetStatus];

            if ($targetStatus === 'accepted') {
                $updates['accepted_at'] = now();
            }
            if ($targetStatus === 'done') {
                $updates['completed_at'] = now();
            }
            if ($targetStatus === 'cancelled') {
                $updates['cancelled_at'] = now();
                $this->restoreStock($booking);
            }

            $this->bookingRepository->update($booking, $updates);
            $this->notifyPatient($booking, $targetStatus);

            return $booking;
        });
    }

    protected function restoreStock(Booking $booking): void
    {
        $loaded = $this->bookingRepository->findById($booking->id) ?? $booking;

        foreach ($loaded->items as $item) {
            $stock = $this->stockRepository->findForUpdate(
                $loaded->blood_bank_id,
                $item->blood_product_id,
                $item->blood_type
            );
            if ($stock !== null) {
                $this->stockRepository->increment($stock, $item->bags);
            }
        }
    }

    protected function notifyPatient(Booking $booking, string $status): void
    {
        if ($booking->patient_id === null) {
            return;
        }

        $title = match ($status) {
            'accepted' => 'تم قبول حجزك #' . $booking->code,
            'done' => 'تم تسليم طلبك #' . $booking->code . ' — يمكنك التقييم الآن',
            'cancelled' => 'تم إلغاء حجزك #' . $booking->code,
            default => 'تحديث على حجزك #' . $booking->code,
        };

        $this->patientNotifRepo->create([
            'patient_id' => $booking->patient_id,
            'booking_id' => $booking->id,
            'type' => 'booking_' . $status,
            'reference_code' => $booking->code,
            'title' => $title,
            'message' => 'يرجى مراجعة صفحة حسابك للتفاصيل.',
        ]);
    }

    protected function maskPhone(string $phone): string
    {
        $clean = trim($phone);
        if (strlen($clean) < 7) {
            return '***';
        }

        return substr($clean, 0, 4) . '****' . substr($clean, -2);
    }
}
