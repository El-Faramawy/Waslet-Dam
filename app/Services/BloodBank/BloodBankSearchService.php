<?php

declare(strict_types=1);

namespace App\Services\BloodBank;

use App\Models\BloodBank;
use App\Models\BloodProduct;
use App\Models\BloodStock;
use App\Repositories\BloodBankRepository;
use App\Repositories\BloodProductRepository;
use App\Repositories\BookingRatingRepository;
use App\Services\Booking\BookingItemPricer;
use Illuminate\Support\Collection;

class BloodBankSearchService
{
    /**
     * @var list<string>
     */
    public const BLOOD_TYPES = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

    public function __construct(
        protected BloodBankRepository $bankRepository,
        protected BloodProductRepository $productRepository,
        protected BookingRatingRepository $ratingRepository
    ) {
    }

    /**
     * @return array{banks_count: int, blood_units: int, other_units: int, availability: array<string, array<string, int>>}
     */
    public function getHomeSummary(): array
    {
        $banks = $this->bankRepository->getActiveWithCatalog();
        $bloodUnits = 0;
        $otherUnits = 0;
        $availability = [];

        foreach ($banks as $bank) {
            foreach ($bank->stocks as $stock) {
                $product = $stock->bloodProduct;
                if ($product === null || ! $product->is_active) {
                    continue;
                }

                $qty = (int) $stock->quantity;
                $code = $product->code;
                $type = $stock->blood_type;
                $availability[$code][$type] = ($availability[$code][$type] ?? 0) + $qty;

                if ($product->group === 'blood') {
                    $bloodUnits += $qty;
                    continue;
                }

                $otherUnits += $qty;
            }
        }

        $productTotals = [];
        foreach ($availability as $code => $typesMap) {
            $productTotals[$code] = array_sum($typesMap);
        }

        $firstProduct = $this->productRepository->getAllActive()->first();
        $firstCode = $firstProduct?->code ?? 'blood';
        $firstUnit = $firstProduct?->unit ?? 'كيس';

        return [
            'banks_count' => $banks->count(),
            'blood_units' => $bloodUnits,
            'other_units' => $otherUnits,
            'availability' => $availability,
            'product_totals' => $productTotals,
            'first_code' => $firstCode,
            'first_unit' => $firstUnit,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function searchBanks(array $filters): array
    {
        $productCode = (string) ($filters['product'] ?? 'blood');
        $bloodType = (string) ($filters['blood_type'] ?? 'A+');
        $filterMode = (string) ($filters['filter'] ?? 'all');
        $cityId = isset($filters['city_id']) && $filters['city_id'] !== '' ? (int) $filters['city_id'] : null;
        $sortBy = (string) ($filters['sort'] ?? 'distance');
        $userLat = isset($filters['lat']) && is_numeric($filters['lat']) ? (float) $filters['lat'] : null;
        $userLng = isset($filters['lng']) && is_numeric($filters['lng']) ? (float) $filters['lng'] : null;

        $product = $this->productRepository->findByCode($productCode);
        if ($product === null) {
            return [];
        }

        $banks = $this->bankRepository->getActiveWithCatalog();
        $ratingMap = $this->ratingRepository->getRevealedSummariesForBanks(
            $banks->pluck('id')->map(fn ($id): int => (int) $id)->all()
        );
        $results = [];

        foreach ($banks as $bank) {
            $rating = $ratingMap[$bank->id] ?? ['average' => 0.0, 'count' => 0];
            $entry = $this->buildResultEntry(
                $bank,
                $product,
                $bloodType,
                $filterMode,
                $cityId,
                $userLat,
                $userLng,
                $rating
            );
            if ($entry !== null) {
                $results[] = $entry;
            }
        }

        return $this->sortResults($results, $sortBy);
    }

    public function distanceKm(float $latOne, float $lngOne, float $latTwo, float $lngTwo): float
    {
        $earthRadius = 6371.0;
        $deltaLat = deg2rad($latTwo - $latOne);
        $deltaLng = deg2rad($lngTwo - $lngOne);

        $arc = sin($deltaLat / 2) * sin($deltaLat / 2)
            + cos(deg2rad($latOne)) * cos(deg2rad($latTwo))
            * sin($deltaLng / 2) * sin($deltaLng / 2);

        $angle = 2 * atan2(sqrt($arc), sqrt(1 - $arc));

        return round($earthRadius * $angle, 1);
    }

    /**
     * @param  array{average: float, count: int}  $rating
     * @return array<string, mixed>|null
     */
    protected function buildResultEntry(
        BloodBank $bank,
        BloodProduct $product,
        string $bloodType,
        string $filterMode,
        ?int $cityId,
        ?float $userLat,
        ?float $userLng,
        array $rating
    ): ?array {
        if ($filterMode === 'gov' && $cityId !== null && $bank->city_id !== $cityId) {
            return null;
        }

        $stock = $this->findStock($bank->stocks, $product->id, $bloodType);
        $quantity = (int) ($stock?->quantity ?? 0);

        if ($quantity <= 0) {
            return null;
        }

        $distance = $this->resolveDistance($bank, $userLat, $userLng);
        $pricingInfo = BookingItemPricer::previewForProduct($bank, $product, $bloodType);

        return [
            'id' => $bank->id,
            'code' => $bank->code,
            'name' => $bank->name,
            'kind' => $bank->kind ?? 'hospital',
            'kind_label' => $this->resolveKindLabel((string) ($bank->kind ?? 'hospital')),
            'hospital_name' => $bank->hospital_name,
            'city_name' => $bank->city?->name ?? '-',
            'coverage_label' => $this->resolveCoverageLabel($bank),
            'address' => $bank->address,
            'phone' => $bank->phone,
            'hours' => $bank->hours,
            'lat' => $bank->lat ?? $bank->city?->lat,
            'lng' => $bank->lng ?? $bank->city?->lng,
            'is_verified' => (bool) $bank->is_verified,
            'quantity' => $quantity,
            'unit' => $product->unit,
            'product_short' => $product->short_label,
            'blood_type' => $bloodType,
            'product_code' => $product->code,
            'product_label' => $product->label,
            'min_price' => $pricingInfo['min_price'],
            'tiers' => $pricingInfo['tiers'],
            'term_text' => $pricingInfo['term_text'],
            'updated_ago' => $stock?->updated_at?->diffForHumans() ?? 'الآن',
            'distance_km' => $distance,
            'rating_avg' => $rating['average'],
            'rating_count' => $rating['count'],
            'booking_url' => route('site.booking', [
                'bank' => $bank->code,
                'kind' => $product->code,
                'type' => $bloodType,
            ]),
        ];
    }

    /**
     * @param  Collection<int, BloodStock>  $stocks
     */
    protected function findStock(Collection $stocks, int $productId, string $bloodType): ?BloodStock
    {
        return $stocks->first(
            fn (BloodStock $stock): bool => $stock->blood_product_id === $productId
                && $stock->blood_type === $bloodType
        );
    }

    protected function resolveDistance(BloodBank $bank, ?float $userLat, ?float $userLng): ?float
    {
        if ($userLat === null || $userLng === null) {
            return null;
        }

        $bankLat = $bank->lat ?? $bank->city?->lat;
        $bankLng = $bank->lng ?? $bank->city?->lng;

        if ($bankLat === null || $bankLng === null) {
            return null;
        }

        return $this->distanceKm($userLat, $userLng, (float) $bankLat, (float) $bankLng);
    }

    protected function resolveKindLabel(string $kind): string
    {
        return match ($kind) {
            'center' => 'مركز نقل دم',
            'bank' => 'بنك دم',
            default => 'مستشفى',
        };
    }

    protected function resolveCoverageLabel(BloodBank $bank): string
    {
        if ($bank->coverage_mode === 'radius') {
            return 'نطاق ' . (int) ($bank->radius_km ?: 100) . ' كم';
        }

        $covered = $bank->coveredCities;
        if ($covered->isEmpty()) {
            return $bank->city?->name ?? '-';
        }

        return $covered->pluck('name')->take(2)->implode('، ');
    }

    /**
     * @param  array<int, array<string, mixed>>  $results
     * @return array<int, array<string, mixed>>
     */
    protected function sortResults(array $results, string $sortBy): array
    {
        usort($results, function (array $left, array $right) use ($sortBy): int {
            if ($sortBy === 'qty') {
                return $right['quantity'] <=> $left['quantity'];
            }

            if ($sortBy === 'price') {
                return $left['min_price'] <=> $right['min_price'];
            }

            $leftDist = $left['distance_km'] ?? 99999.0;
            $rightDist = $right['distance_km'] ?? 99999.0;

            return $leftDist <=> $rightDist;
        });

        return $results;
    }
}
