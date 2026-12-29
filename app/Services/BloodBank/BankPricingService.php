<?php

declare(strict_types=1);

namespace App\Services\BloodBank;

use App\Models\BankPricingTier;
use App\Models\BloodBank;
use App\Repositories\BankPricingTierRepository;
use App\Repositories\BankTermPresetRepository;
use App\Repositories\BankTypePriceRepository;
use App\Repositories\BankTypeRuleRepository;
use App\Repositories\BloodBankRepository;
use App\Repositories\BloodProductRepository;
use App\Services\Booking\BookingItemPricer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BankPricingService
{
    public function __construct(
        protected BloodBankRepository $bankRepository,
        protected BloodProductRepository $productRepository,
        protected BankPricingTierRepository $tierRepository,
        protected BankTermPresetRepository $presetRepository,
        protected BankTypeRuleRepository $ruleRepository,
        protected BankTypePriceRepository $priceRepository
    ) {
    }

    /**
     * Build the authoritative catalog payload for the direct booking page.
     *
     * @return array<string, mixed>
     */
    public function getBankCatalog(BloodBank $bank): array
    {
        $loaded = $this->bankRepository->findWithRelations($bank->id) ?? $bank;
        $products = $this->productRepository->getAllActive();
        $stocks = [];

        foreach ($loaded->stocks as $stock) {
            $stocks[$stock->blood_product_id][$stock->blood_type] = (int) $stock->quantity;
        }

        $tiers = $loaded->pricingTiers->groupBy('blood_product_id')->map(
            fn (Collection $rows): array => $rows->map(fn (BankPricingTier $tier): array => [
                'id' => $tier->id,
                'title' => $tier->title,
                'badge' => $tier->badge,
                'price_per_bag' => (int) $tier->price_per_bag,
                'donors_per_bag' => (int) $tier->donors_per_bag,
                'donor_scope' => $tier->donor_scope,
            ])->values()->all()
        )->all();

        $typePrices = [];
        $typeDiffs = [];
        foreach ($products as $product) {
            foreach (BloodBankSearchService::BLOOD_TYPES as $bloodType) {
                $typeDiffs[$product->id][$bloodType] = BookingItemPricer::computeTypeDiff($loaded, $product->id, $bloodType);
            }
        }
        foreach ($loaded->typePrices as $row) {
            $typePrices[$row->blood_product_id][$row->blood_type] = (int) $row->price;
        }

        $typeRules = [];
        foreach ($loaded->typeRules as $rule) {
            $typeRules[$rule->blood_product_id][$rule->blood_type] = [
                'allowed_tier_ids' => $rule->allowed_tier_ids,
                'term' => $rule->custom_term ?: ($rule->termPreset?->text ?? $loaded->terms_text),
            ];
        }

        return [
            'bank' => $loaded,
            'products' => $products,
            'stocks' => $stocks,
            'tiers' => $tiers,
            'type_prices' => $typePrices,
            'type_diffs' => $typeDiffs,
            'type_rules' => $typeRules,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getPricingData(BloodBank $bank): array
    {
        $products = $this->productRepository->getAllActive();
        $tiersByProd = $this->tierRepository->getByBank($bank->id)->groupBy('blood_product_id');
        $rulesByProd = $this->ruleRepository->getByBank($bank->id)->groupBy('blood_product_id');
        $pricesByProd = $this->priceRepository->getByBank($bank->id)->groupBy('blood_product_id');

        $productsData = [];
        foreach ($products as $product) {
            $prodTiers = $tiersByProd->get($product->id, collect());
            $prodRules = $rulesByProd->get($product->id, collect())->keyBy('blood_type');
            $prodPrices = $pricesByProd->get($product->id, collect())->keyBy('blood_type');
            $baseMin = (int) ($prodTiers->min('price_per_bag') ?? $product->base_price);
            $positiveRefs = $prodPrices->filter(fn (object $item): bool => (int) $item->price > 0);
            $refMin = $positiveRefs->isNotEmpty() ? (int) $positiveRefs->min('price') : $baseMin;

            $typeRows = [];
            foreach (BloodBankSearchService::BLOOD_TYPES as $type) {
                $rule = $prodRules->get($type);
                $savedPrice = (int) ($prodPrices->get($type)?->price ?? 0);
                $priceVal = $savedPrice > 0 ? $savedPrice : $refMin;
                $diff = max(0, $priceVal - $refMin);
                $typeRows[] = [
                    'type' => $type,
                    'is_rare' => in_array($type, ['O-', 'AB-', 'B-', 'A-'], true),
                    'rule' => $rule,
                    'allowed_ids' => is_array($rule?->allowed_tier_ids) ? $rule->allowed_tier_ids : [],
                    'price_val' => $priceVal,
                    'diff' => $diff,
                    'diff_label' => $diff > 0 ? ('+' . number_format($diff) . ' ج.م فوق الخيارات') : 'السعر الأساسي (0 زيادة)',
                ];
            }

            $productsData[] = [
                'product' => $product,
                'tiers' => $prodTiers,
                'base_min' => $baseMin,
                'ref_min' => $refMin,
                'type_rows' => $typeRows,
            ];
        }

        return [
            'products' => $products,
            'products_data' => $productsData,
            'blood_types' => BloodBankSearchService::BLOOD_TYPES,
            'presets' => $this->presetRepository->getByBank($bank->id),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function saveTiers(BloodBank $bank, int $productId, array $rows): void
    {
        DB::transaction(function () use ($bank, $productId, $rows): void {
            $keepIds = [];

            foreach (array_values($rows) as $index => $row) {
                $payload = [
                    'blood_bank_id' => $bank->id,
                    'blood_product_id' => $productId,
                    'title' => (string) $row['title'],
                    'badge' => $row['badge'] ?? null,
                    'price_per_bag' => (int) $row['price_per_bag'],
                    'donors_per_bag' => (int) ($row['donors_per_bag'] ?? 0),
                    'donor_scope' => (string) ($row['donor_scope'] ?? 'none'),
                    'sort_order' => $index,
                ];

                $tierId = isset($row['id']) && $row['id'] !== '' ? (int) $row['id'] : null;
                $existing = $tierId !== null
                    ? $this->tierRepository->findByIdAndBank($tierId, $bank->id)
                    : null;

                if ($existing !== null) {
                    $this->tierRepository->update($existing, $payload);
                    $keepIds[] = $existing->id;
                    continue;
                }

                $created = $this->tierRepository->create($payload);
                $keepIds[] = $created->id;
            }

            $this->tierRepository->deleteMissing($bank->id, $productId, $keepIds);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function saveTypeRules(BloodBank $bank, int $productId, array $rows): void
    {
        DB::transaction(function () use ($bank, $productId, $rows): void {
            foreach ($rows as $row) {
                $tierIds = isset($row['allowed_tier_ids']) && is_array($row['allowed_tier_ids'])
                    ? array_values(array_map('intval', $row['allowed_tier_ids']))
                    : null;

                $this->ruleRepository->upsertRule(
                    $bank->id,
                    $productId,
                    (string) $row['blood_type'],
                    [
                        'term_preset_id' => ! empty($row['term_preset_id']) ? (int) $row['term_preset_id'] : null,
                        'allowed_tier_ids' => $tierIds,
                        'custom_term' => $row['custom_term'] ?? null,
                    ]
                );
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function savePreset(BloodBank $bank, array $data): void
    {
        $presetId = isset($data['id']) && $data['id'] !== '' ? (int) $data['id'] : null;
        $existing = $presetId !== null
            ? $this->presetRepository->findByIdAndBank($presetId, $bank->id)
            : null;

        if ($existing !== null) {
            $this->presetRepository->update($existing, [
                'name' => (string) $data['name'],
                'text' => (string) $data['text'],
            ]);

            return;
        }

        $this->presetRepository->create([
            'blood_bank_id' => $bank->id,
            'name' => (string) $data['name'],
            'text' => (string) $data['text'],
        ]);
    }

    public function deletePreset(BloodBank $bank, int $presetId): void
    {
        $preset = $this->presetRepository->findByIdAndBank($presetId, $bank->id);
        if ($preset !== null) {
            $this->presetRepository->delete($preset);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function saveTypePrices(BloodBank $bank, int $productId, array $rows): void
    {
        DB::transaction(function () use ($bank, $productId, $rows): void {
            foreach ($rows as $row) {
                $this->priceRepository->upsertPrice(
                    $bank->id,
                    $productId,
                    (string) $row['blood_type'],
                    (int) ($row['price'] ?? 0)
                );
            }
        });
    }
}
