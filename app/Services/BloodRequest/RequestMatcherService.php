<?php

declare(strict_types=1);

namespace App\Services\BloodRequest;

use App\Models\BloodBank;
use App\Models\BloodRequest;
use App\Models\BloodStock;
use App\Repositories\BankNotificationRepository;
use App\Repositories\BloodBankRepository;
use App\Services\BloodBank\BloodBankSearchService;
use Illuminate\Support\Collection;

class RequestMatcherService
{
    public function __construct(
        protected BloodBankRepository $bankRepository,
        protected BankNotificationRepository $bankNotifRepo,
        protected BloodBankSearchService $searchService
    ) {
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return Collection<int, BloodBank>
     */
    public function findEligibleBanks(array $items, ?int $cityId, ?float $lat, ?float $lng): Collection
    {
        return $this->bankRepository->getActiveWithCatalog()->filter(
            fn (BloodBank $bank): bool => $this->matchesBank($bank, $items, $cityId, $lat, $lng)
        )->values();
    }

    /**
     * Check whether a pre-loaded bank covers the location and holds sufficient stock for all items.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    public function matchesBank(BloodBank $bank, array $items, ?int $cityId, ?float $lat, ?float $lng): bool
    {
        return $this->coversLocation($bank, $cityId, $lat, $lng)
            && $this->hasAllItemsStock($bank, $items);
    }

    /**
     * @param  Collection<int, BloodBank>  $eligibleBanks
     */
    public function notifyEligibleBanks(Collection $eligibleBanks, BloodRequest $bloodRequest): void
    {
        $prefix = $bloodRequest->urgency === 'urgent' ? 'طلب عاجل جديد #' : 'طلب موحّد جديد #';

        foreach ($eligibleBanks as $bank) {
            $this->bankNotifRepo->create([
                'blood_bank_id' => $bank->id,
                'type' => 'new_request',
                'reference_code' => $bloodRequest->code,
                'title' => $prefix . $bloodRequest->code,
                'message' => 'طلب مطابق لنطاقك ورصيدك — بانتظار عرض القبول.',
            ]);
        }
    }

    protected function coversLocation(BloodBank $bank, ?int $cityId, ?float $lat, ?float $lng): bool
    {
        if ($bank->coverage_mode === 'radius' && $lat !== null && $lng !== null) {
            $bankLat = $bank->lat ?? $bank->city?->lat;
            $bankLng = $bank->lng ?? $bank->city?->lng;
            if ($bankLat === null || $bankLng === null) {
                return false;
            }

            return $this->searchService->distanceKm($lat, $lng, (float) $bankLat, (float) $bankLng)
                <= $bank->radius_km;
        }

        if ($cityId === null || $bank->city_id === $cityId) {
            return true;
        }

        return $bank->coveredCities->contains('id', $cityId);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function hasAllItemsStock(BloodBank $bank, array $items): bool
    {
        foreach ($items as $item) {
            $productId = (int) $item['blood_product_id'];
            $bloodType = (string) $item['blood_type'];
            $bags = (int) $item['bags'];

            $stock = $bank->stocks->first(
                fn (BloodStock $row): bool => $row->blood_product_id === $productId && $row->blood_type === $bloodType
            );

            if ($stock === null || $stock->quantity < $bags) {
                return false;
            }
        }

        return true;
    }
}
