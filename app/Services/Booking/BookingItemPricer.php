<?php

declare(strict_types=1);

namespace App\Services\Booking;

use App\Models\BankPricingTier;
use App\Models\BankTypePrice;
use App\Models\BankTypeRule;
use App\Models\BloodBank;
use App\Models\BloodProduct;

class BookingItemPricer
{
    /**
     * Resolve authoritative server-side pricing, donors, and terms snapshot for one booking item.
     *
     * @return array<string, mixed>
     */
    public function resolve(
        BloodBank $bank,
        BloodProduct $product,
        string $bloodType,
        ?int $tierId,
        int $bags
    ): array {
        $tier = $tierId !== null
            ? $bank->pricingTiers->first(
                fn (BankPricingTier $row): bool => $row->id === $tierId
                    && $row->blood_product_id === $product->id
            )
            : $bank->pricingTiers
                ->where('blood_product_id', $product->id)
                ->sortBy('price_per_bag')
                ->first();

        $unitPrice = $tier !== null
            ? self::resolveTierPrice($bank, $product->id, $bloodType, $tier)
            : max(0, (int) $product->base_price);

        $rule = $bank->typeRules->first(
            fn (BankTypeRule $row): bool => $row->blood_product_id === $product->id
                && $row->blood_type === $bloodType
        );
        $termSnapshot = $rule?->custom_term ?: ($rule?->termPreset?->text ?? $bank->terms_text);
        $donorsPerBag = (int) ($tier?->donors_per_bag ?? 0);

        return [
            'blood_product_id' => $product->id,
            'blood_type' => $bloodType,
            'bags' => $bags,
            'tier_id' => $tier?->id,
            'tier_title' => $tier?->title ?? 'السعر الأساسي',
            'unit_price' => $unitPrice,
            'subtotal' => $unitPrice * $bags,
            'donors_required' => $donorsPerBag * $bags,
            'donor_scope' => $tier?->donor_scope ?? 'none',
            'term_snapshot' => $termSnapshot,
        ];
    }

    /**
     * Build resolved tier list, min price, and active term for bank cards and catalog previews.
     *
     * @return array{min_price: int, tiers: array<int, array<string, mixed>>, term_text: string}
     */
    public static function previewForProduct(BloodBank $bank, BloodProduct $product, string $bloodType): array
    {
        $rule = $bank->typeRules->first(
            fn (BankTypeRule $row): bool => $row->blood_product_id === $product->id
                && $row->blood_type === $bloodType
        );
        $allTiers = $bank->pricingTiers->where('blood_product_id', $product->id)->sortBy('price_per_bag');
        $allowedIds = is_array($rule?->allowed_tier_ids) ? $rule->allowed_tier_ids : [];
        $filtered = $allowedIds !== []
            ? $allTiers->filter(fn (BankPricingTier $tier): bool => in_array($tier->id, $allowedIds, true))
            : $allTiers;
        $activeTiers = $filtered->isNotEmpty() ? $filtered : $allTiers;

        $tiers = $activeTiers->map(fn (BankPricingTier $tier): array => [
            'id' => $tier->id,
            'title' => $tier->title,
            'price' => self::resolveTierPrice($bank, $product->id, $bloodType, $tier),
            'donors_per_bag' => (int) $tier->donors_per_bag,
            'donor_scope' => (string) $tier->donor_scope,
            'donor_label' => self::formatDonorLabel((int) $tier->donors_per_bag, (string) $tier->donor_scope),
        ])->values()->all();

        $minPrice = $tiers !== [] ? (int) min(array_column($tiers, 'price')) : max(0, (int) $product->base_price);
        $termText = (string) ($rule?->custom_term ?: ($rule?->termPreset?->text ?? ''));

        return [
            'min_price' => $minPrice,
            'tiers' => $tiers,
            'term_text' => $termText,
        ];
    }

    public static function formatDonorLabel(int $donors, string $scope): string
    {
        if ($donors <= 0 || $scope === 'none') {
            return 'بدون متبرعين';
        }

        $scopeText = $scope === 'same' ? 'نفس الفصيلة' : 'أي فصيلة';
        $countText = $donors === 1 ? 'متبرع واحد' : ($donors === 2 ? 'متبرعان' : $donors . ' متبرعين');

        return $countText . ' (' . $scopeText . ')';
    }

    /**
     * Resolve exact unit price for a specific (product, blood_type, tier) cell.
     * Falls back to the tier's default price_per_bag when no custom override is stored.
     */
    public static function resolveTierPrice(
        BloodBank $bank,
        int $productId,
        string $bloodType,
        BankPricingTier $tier
    ): int {
        $row = $bank->typePrices->first(
            fn (BankTypePrice $item): bool => $item->blood_product_id === $productId
                && $item->blood_type === $bloodType
        );

        $map = is_array($row?->tier_prices) ? $row->tier_prices : [];
        $key = (string) $tier->id;
        if (array_key_exists($key, $map) && $map[$key] !== null && $map[$key] !== '') {
            return max(0, (int) $map[$key]);
        }

        return max(0, (int) $tier->price_per_bag);
    }

    /**
     * Keep only values that differ from the tier's Tab-1 default so non-customized types inherit Tab-1 updates.
     *
     * @param  array<int|string, mixed>  $rawMap
     * @param  array<int|string, mixed>  $tierDefaults
     * @return array<string, int>
     */
    public static function filterCustomTierPrices(array $rawMap, array $tierDefaults): array
    {
        $cleaned = [];
        foreach ($rawMap as $tierId => $val) {
            if ($val === null || $val === '') {
                continue;
            }

            $numeric = max(0, (int) $val);
            $defaultVal = isset($tierDefaults[$tierId]) ? (int) $tierDefaults[$tierId] : null;
            if ($defaultVal !== null && $numeric === $defaultVal) {
                continue;
            }

            $cleaned[(string) $tierId] = $numeric;
        }

        return $cleaned;
    }
}
