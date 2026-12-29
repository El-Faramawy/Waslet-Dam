<?php

declare(strict_types=1);

namespace App\Services\BloodBank;

use App\Models\BloodBank;
use App\Models\BloodProduct;
use App\Repositories\BankActivityLogRepository;
use App\Repositories\BankPricingTierRepository;
use App\Repositories\BankTypePriceRepository;
use App\Repositories\BloodProductRepository;
use App\Repositories\BloodStockRepository;
use App\Repositories\BookingRepository;
use App\Services\BloodBank\BloodBankSearchService as SearchSvc;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function __construct(
        protected BloodStockRepository $stockRepository,
        protected BloodProductRepository $productRepository,
        protected BankActivityLogRepository $logRepository,
        protected BookingRepository $bookingRepository,
        protected BankPricingTierRepository $tierRepository,
        protected BankTypePriceRepository $typePriceRepository
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverview(BloodBank $bank): array
    {
        $products = $this->productRepository->getAllActive();
        $stocks = $this->stockRepository->getByBank($bank->id);
        $matrix = [];
        $bloodTotal = 0;
        $otherTotal = 0;
        $lowCount = 0;

        foreach ($stocks as $stock) {
            $matrix[$stock->blood_product_id][$stock->blood_type] = (int) $stock->quantity;
            if ($stock->bloodProduct?->group === 'blood') {
                $bloodTotal += (int) $stock->quantity;
            }
            if ($stock->bloodProduct?->group !== 'blood') {
                $otherTotal += (int) $stock->quantity;
            }
            if ($stock->quantity <= 5) {
                $lowCount++;
            }
        }

        $tiersByProduct = $this->tierRepository->getByBank($bank->id)->groupBy('blood_product_id');
        $pricesByProduct = $this->typePriceRepository->getByBank($bank->id)->groupBy('blood_product_id');

        return [
            'products' => $products,
            'product_tabs' => $this->buildProductTabs($products, $matrix, $tiersByProduct, $pricesByProduct),
            'blood_types' => SearchSvc::BLOOD_TYPES,
            'matrix' => $matrix,
            'blood_total' => $bloodTotal,
            'other_total' => $otherTotal,
            'low_count' => $lowCount,
            'pending_bookings' => $this->bookingRepository->countPendingByBank($bank->id),
            'logs' => $this->logRepository->getLatestForBank($bank->id, 25),
        ];
    }

    /**
     * @param  Collection<int, BloodProduct>  $products
     * @param  array<int, array<string, int>>  $matrix
     * @param  Collection<int, Collection<int, mixed>>  $tiersByProduct
     * @param  Collection<int, Collection<int, mixed>>  $pricesByProduct
     * @return array<int, array<string, mixed>>
     */
    protected function buildProductTabs(
        Collection $products,
        array $matrix,
        Collection $tiersByProduct,
        Collection $pricesByProduct
    ): array {
        $productTabs = [];

        foreach ($products as $product) {
            $tiers = $tiersByProduct->get($product->id, collect());
            $typePrices = $pricesByProduct->get($product->id, collect())->keyBy('blood_type');
            $positiveRefs = $typePrices->filter(fn (object $item): bool => (int) $item->price > 0);
            $refMin = $positiveRefs->isNotEmpty() ? (int) $positiveRefs->min('price') : 0;
            $baseMin = $tiers->isNotEmpty() ? (int) $tiers->min('price_per_bag') : (int) $product->base_price;
            $baseMax = $tiers->isNotEmpty() ? (int) $tiers->max('price_per_bag') : (int) $product->base_price;
            $productRows = $matrix[$product->id] ?? [];
            $rows = [];
            foreach (SearchSvc::BLOOD_TYPES as $type) {
                $savedRef = (int) ($typePrices->get($type)?->price ?? 0);
                $diff = ($refMin > 0 && $savedRef > $refMin) ? ($savedRef - $refMin) : 0;
                $rows[] = $this->buildStockRow(
                    $type,
                    (int) ($productRows[$type] ?? 0),
                    $baseMin + $diff,
                    $baseMax + $diff,
                    $diff
                );
            }

            $productTabs[] = [
                'product' => $product,
                'total' => array_sum($productRows),
                'price_text' => $this->formatRangeLabel($baseMin, $baseMax),
                'rows' => $rows,
            ];
        }

        return $productTabs;
    }

    protected function formatRangeLabel(int $minPrice, int $maxPrice): string
    {
        if ($minPrice === $maxPrice) {
            return number_format($minPrice) . ' ج.م';
        }

        return number_format($minPrice) . ' – ' . number_format($maxPrice) . ' ج.م';
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildStockRow(string $type, int $qty, int $minPrice, int $maxPrice, int $diff): array
    {
        $levelBar = 'lvl-high';
        $levelCls = 'bg-success';
        $levelLabel = 'متوفر';

        if ($qty === 0) {
            $levelBar = 'lvl-low';
            $levelCls = 'bg-danger';
            $levelLabel = 'نافد';
        }
        if ($qty > 0 && $qty <= 5) {
            $levelBar = 'lvl-mid';
            $levelCls = 'bg-warning text-dark';
            $levelLabel = 'منخفض';
        }

        return [
            'type' => $type,
            'qty' => $qty,
            'pct' => min(100, (int) round(($qty / 25) * 100)),
            'lvl_bar' => $levelBar,
            'lvl_cls' => $levelCls,
            'lvl_label' => $levelLabel,
            'has_custom_price' => $diff > 0,
            'diff_label' => $diff > 0 ? ('+' . number_format($diff) . ' ج فرق ندرة') : '',
            'price_display' => $this->formatRangeLabel($minPrice, $maxPrice),
        ];
    }

    public function setQuantity(BloodBank $bank, int $productId, string $bloodType, int $quantity): int
    {
        $product = $this->productRepository->findById($productId);
        $safeQty = max(0, $quantity);

        return DB::transaction(function () use ($bank, $productId, $bloodType, $safeQty, $product): int {
            $existing = $this->stockRepository->findForUpdate($bank->id, $productId, $bloodType);
            $oldQty = (int) ($existing?->quantity ?? 0);

            $this->stockRepository->upsertQuantity($bank->id, $productId, $bloodType, $safeQty);

            $delta = $safeQty - $oldQty;
            if ($delta !== 0) {
                $logType = $delta > 0 ? 'add' : 'sub';
                $label = $product?->short_label ?? 'مشتق';
                $this->logRepository->createLog(
                    $bank->id,
                    $logType,
                    'تعديل ' . $label . ' (' . $bloodType . ') من ' . $oldQty . ' إلى ' . $safeQty
                );
            }

            return $safeQty;
        });
    }

    public function applyBatch(BloodBank $bank, int $productId, string $bloodType, int $amount, string $mode): int
    {
        return DB::transaction(function () use ($bank, $productId, $bloodType, $amount, $mode): int {
            $existing = $this->stockRepository->findForUpdate($bank->id, $productId, $bloodType);
            $oldQty = (int) ($existing?->quantity ?? 0);
            $newQty = $mode === 'sub' ? max(0, $oldQty - $amount) : $oldQty + $amount;

            $this->stockRepository->upsertQuantity($bank->id, $productId, $bloodType, $newQty);

            $product = $this->productRepository->findById($productId);
            $label = $product?->short_label ?? 'مشتق';
            $actionText = $mode === 'sub' ? 'خصم دفعة' : 'إضافة دفعة';
            $this->logRepository->createLog(
                $bank->id,
                $mode === 'sub' ? 'sub' : 'add',
                $actionText . ' (' . $amount . ') من ' . $label . ' ' . $bloodType . ' → ' . $newQty
            );

            return $newQty;
        });
    }
}
