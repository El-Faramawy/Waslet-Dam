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

        $typePrice = $bank->typePrices->first(
            fn (BankTypePrice $row): bool => $row->blood_product_id === $product->id
                && $row->blood_type === $bloodType
        );

        $unitPrice = $tier !== null ? (int) $tier->price_per_bag : (int) $product->base_price;
        if ($typePrice !== null && $typePrice->price > 0) {
            $unitPrice = (int) $typePrice->price;
        }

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
}
