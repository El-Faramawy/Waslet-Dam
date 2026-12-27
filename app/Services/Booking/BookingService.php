<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Exceptions\BusinessException;
use App\Models\BloodBank;
use App\Models\BloodProduct;
use App\Models\Booking;
use App\Models\Patient;
use App\Repositories\BankNotificationRepository;
use App\Repositories\BloodBankRepository;
use App\Repositories\BloodProductRepository;
use App\Repositories\BloodStockRepository;
use App\Repositories\BookingRepository;
use App\Services\Patient\DocumentDeduplicationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(
        protected BloodBankRepository $bankRepository,
        protected BloodProductRepository $productRepository,
        protected BloodStockRepository $stockRepository,
        protected BookingRepository $bookingRepository,
        protected BankNotificationRepository $notifRepository,
        protected DocumentDeduplicationService $dedupService,
        protected BookingItemPricer $itemPricer
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function createDirectBooking(
        array $payload,
        ?Patient $patient,
        ?UploadedFile $letterFile,
        ?UploadedFile $idFile
    ): Booking {
        $bank = $this->bankRepository->findWithRelations((int) $payload['blood_bank_id']);
        if ($bank === null || ! $bank->is_active) {
            throw new BusinessException('بنك الدم غير متاح حالياً.', 404);
        }

        return DB::transaction(function () use ($bank, $payload, $patient, $letterFile, $idFile): Booking {
            $computed = $this->computeAndDeductItems($bank, (array) $payload['items']);

            $letterDocId = $letterFile !== null
                ? $this->dedupService->storeOrReuse($letterFile)->id
                : null;
            $idDocId = $idFile !== null
                ? $this->dedupService->storeOrReuse($idFile)->id
                : $patient?->id_document_id;

            $booking = $this->bookingRepository->create([
                'code' => 'WD-' . random_int(10000, 99999),
                'blood_bank_id' => $bank->id,
                'patient_id' => $patient?->id,
                'city_id' => $payload['city_id'] ?? $bank->city_id,
                'source' => 'direct',
                'patient_name' => (string) $payload['patient_name'],
                'phone' => (string) $payload['phone'],
                'hospital' => $payload['hospital'] ?? null,
                'total_bags' => $computed['total_bags'],
                'total_amount' => $computed['total_amount'],
                'donors_required' => $computed['total_donors'],
                'tier_title' => $computed['tier_summary'],
                'donor_summary' => $computed['donor_summary'],
                'status' => 'pending',
                'letter_document_id' => $letterDocId,
                'id_document_id' => $idDocId,
            ]);

            $this->bookingRepository->createItems($booking, $computed['items']);
            $this->notifyBank($bank->id, $booking);

            return $booking;
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array<string, mixed>
     */
    protected function computeAndDeductItems(BloodBank $bank, array $rawItems): array
    {
        $products = $this->productRepository->getAllActive()->keyBy('id');
        $items = [];
        $totalBags = 0;
        $totalAmount = 0;
        $totalDonors = 0;
        $tierTitles = [];

        foreach ($rawItems as $row) {
            $productId = (int) $row['blood_product_id'];
            $bloodType = (string) $row['blood_type'];
            $bags = (int) $row['bags'];
            $tierId = isset($row['tier_id']) && $row['tier_id'] !== '' ? (int) $row['tier_id'] : null;

            $product = $products->get($productId);
            if (! $product instanceof BloodProduct) {
                throw new BusinessException('أحد المشتقات المطلوبة غير متاح.', 422);
            }

            $stock = $this->stockRepository->findForUpdate($bank->id, $productId, $bloodType);
            if ($stock === null || $stock->quantity < $bags) {
                throw new BusinessException(
                    'الرصيد غير كافٍ من ' . $product->short_label . ' فصيلة ' . $bloodType,
                    422
                );
            }

            $this->stockRepository->decrement($stock, $bags);
            $priced = $this->itemPricer->resolve($bank, $product, $bloodType, $tierId, $bags);

            $totalBags += $bags;
            $totalAmount += $priced['subtotal'];
            $totalDonors += $priced['donors_required'];
            $tierTitles[] = $priced['tier_title'];
            $items[] = $priced;
        }

        $uniqueTitles = array_values(array_unique(array_filter($tierTitles)));

        return [
            'items' => $items,
            'total_bags' => $totalBags,
            'total_amount' => $totalAmount,
            'total_donors' => $totalDonors,
            'tier_summary' => count($uniqueTitles) === 1 ? $uniqueTitles[0] : 'طلب مختلط',
            'donor_summary' => $totalDonors > 0 ? $totalDonors . ' متبرع مطلوب' : 'بدون متبرعين',
        ];
    }

    protected function notifyBank(int $bankId, Booking $booking): void
    {
        $this->notifRepository->create([
            'blood_bank_id' => $bankId,
            'type' => 'new_booking',
            'reference_code' => $booking->code,
            'title' => 'حجز مباشر جديد #' . $booking->code,
            'message' => 'طلب من ' . $booking->patient_name . ' بعدد ' . $booking->total_bags . ' أكياس.',
        ]);
    }
}
