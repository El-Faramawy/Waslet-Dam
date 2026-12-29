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

        $tierOverrides = [];
        foreach ($loaded->typePrices as $row) {
            if (is_array($row->tier_prices) && $row->tier_prices !== []) {
                $tierOverrides[$row->blood_product_id][$row->blood_type] = $row->tier_prices;
            }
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
            'tier_price_overrides' => $tierOverrides,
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
            $prodTiers = $tiersByProd->get($product->id, collect())->values();
            $prodRules = $rulesByProd->get($product->id, collect())->keyBy('blood_type');
            $prodPrices = $pricesByProd->get($product->id, collect())->keyBy('blood_type');

            $typeRows = [];
            foreach (BloodBankSearchService::BLOOD_TYPES as $type) {
                $typeRows[] = $this->buildMatrixTypeRow(
                    $type,
                    $prodRules->get($type),
                    $prodPrices->get($type),
                    $prodTiers
                );
            }

            $productsData[] = [
                'product' => $product,
                'tiers' => $prodTiers,
                'tier_headers' => $prodTiers->map(fn (BankPricingTier $tier): array => [
                    'id' => $tier->id,
                    'title' => $tier->title,
                    'default_price' => (int) $tier->price_per_bag,
                    'donor_label' => BookingItemPricer::formatDonorLabel(
                        (int) $tier->donors_per_bag,
                        (string) $tier->donor_scope
                    ),
                ])->all(),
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
     * @param  Collection<int, BankPricingTier>  $prodTiers
     * @return array<string, mixed>
     */
    protected function buildMatrixTypeRow(
        string $type,
        mixed $rule,
        mixed $priceRow,
        Collection $prodTiers
    ): array {
        $savedMap = is_array($priceRow?->tier_prices) ? $priceRow->tier_prices : [];
        $tierCells = [];

        foreach ($prodTiers as $tier) {
            $tierCells[] = $this->buildMatrixCell($tier, $savedMap);
        }

        return [
            'type' => $type,
            'is_rare' => in_array($type, ['O-', 'AB-', 'B-', 'A-'], true),
            'rule' => $rule,
            'allowed_ids' => is_array($rule?->allowed_tier_ids) ? $rule->allowed_tier_ids : [],
            'tier_cells' => $tierCells,
        ];
    }

    /**
     * @param  array<string, mixed>  $savedMap
     * @return array<string, mixed>
     */
    protected function buildMatrixCell(BankPricingTier $tier, array $savedMap): array
    {
        $key = (string) $tier->id;
        $rawVal = $savedMap[$key] ?? null;
        $customVal = ($rawVal !== null && $rawVal !== '') ? max(0, (int) $rawVal) : null;
        $defaultVal = (int) $tier->price_per_bag;
        $diff = $customVal !== null ? ($customVal - $defaultVal) : 0;

        return [
            'tier_id' => $tier->id,
            'default_price' => $defaultVal,
            'custom_price' => $customVal,
            'diff' => $diff,
            'diff_label' => ($customVal !== null && $diff !== 0)
                ? (($diff > 0 ? '+' : '') . number_format($diff) . ' ج')
                : '',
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
        $tierDefaults = $this->tierRepository->getByBank($bank->id)
            ->where('blood_product_id', $productId)
            ->pluck('price_per_bag', 'id')
            ->all();

        DB::transaction(function () use ($bank, $productId, $rows, $tierDefaults): void {
            foreach ($rows as $row) {
                $rawMap = isset($row['tier_prices']) && is_array($row['tier_prices'])
                    ? $row['tier_prices']
                    : [];
                $cleaned = BookingItemPricer::filterCustomTierPrices($rawMap, $tierDefaults);

                $this->priceRepository->upsertTierPrices(
                    $bank->id,
                    $productId,
                    (string) $row['blood_type'],
                    $cleaned
                );
            }
        });
    }
}
