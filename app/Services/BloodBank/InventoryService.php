<?php

declare(strict_types=1);

namespace App\Services\BloodBank;

use App\Models\BloodBank;
use App\Repositories\BankActivityLogRepository;
use App\Repositories\BankPricingTierRepository;
use App\Repositories\BloodProductRepository;
use App\Repositories\BloodStockRepository;
use App\Repositories\BookingRepository;
use App\Services\BloodBank\BloodBankSearchService as SearchSvc;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function __construct(
        protected BloodStockRepository $stockRepository,
        protected BloodProductRepository $productRepository,
        protected BankActivityLogRepository $logRepository,
        protected BookingRepository $bookingRepository,
        protected BankPricingTierRepository $tierRepository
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
        $productTabs = [];

        foreach ($products as $product) {
            $tiers = $tiersByProduct->get($product->id, collect());
            $minPrice = $tiers->isNotEmpty() ? (int) $tiers->min('price_per_bag') : (int) $product->base_price;
            $maxPrice = $tiers->isNotEmpty() ? (int) $tiers->max('price_per_bag') : (int) $product->base_price;
            $priceText = $minPrice === $maxPrice
                ? number_format($minPrice) . ' ج.م'
                : number_format($minPrice) . ' – ' . number_format($maxPrice) . ' ج.م';

            $rows = [];
            foreach (SearchSvc::BLOOD_TYPES as $type) {
                $qty = (int) ($matrix[$product->id][$type] ?? 0);
                $rows[] = [
                    'type' => $type,
                    'qty' => $qty,
                    'pct' => min(100, (int) round(($qty / 25) * 100)),
                    'lvl_bar' => $qty === 0 ? 'low' : ($qty <= 5 ? 'mid' : 'high'),
                    'lvl_cls' => $qty === 0 ? 'bg-danger' : ($qty <= 5 ? 'bg-warning text-dark' : 'bg-success'),
                    'lvl_label' => $qty === 0 ? 'نافد' : ($qty <= 5 ? 'منخفض' : 'متوفر'),
                ];
            }

            $productTabs[] = [
                'product' => $product,
                'total' => array_sum($matrix[$product->id] ?? []),
                'price_text' => $priceText,
                'rows' => $rows,
            ];
        }

        return [
            'products' => $products,
            'product_tabs' => $productTabs,
            'blood_types' => SearchSvc::BLOOD_TYPES,
            'matrix' => $matrix,
            'blood_total' => $bloodTotal,
            'other_total' => $otherTotal,
            'low_count' => $lowCount,
            'pending_bookings' => $this->bookingRepository->countPendingByBank($bank->id),
            'logs' => $this->logRepository->getLatestForBank($bank->id, 25),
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
