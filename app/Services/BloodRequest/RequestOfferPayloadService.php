<?php

declare(strict_types=1);

namespace App\Services\BloodRequest;

use App\Models\BloodBank;
use App\Models\BloodRequest;
use App\Models\BloodRequestOffer;
use App\Repositories\BloodBankRepository;
use App\Services\BloodBank\BloodBankSearchService;
use App\Services\Booking\BookingItemPricer;
use Illuminate\Support\Collection;

class RequestOfferPayloadService
{
    public function __construct(protected BloodBankRepository $bankRepository)
    {
    }

    /**
     * @return list<string>
     */
    public function bloodTypes(): array
    {
        return BloodBankSearchService::BLOOD_TYPES;
    }

    /**
     * Enrich incoming request entries with per-item editable pricing options for this bank.
     *
     * @param  Collection<int, array<string, mixed>>  $entries
     * @return Collection<int, array<string, mixed>>
     */
    public function enrichBankEntries(BloodBank $bank, Collection $entries): Collection
    {
        $loadedBank = $this->bankRepository->findWithRelations($bank->id) ?? $bank;

        return $entries->map(function (array $entry) use ($loadedBank): array {
            /** @var BloodRequest $bloodRequest */
            $bloodRequest = $entry['request'];
            /** @var BloodRequestOffer|null $myOffer */
            $myOffer = $entry['my_offer'];

            $entry['offer_items'] = $this->buildBankItemBlueprints($loadedBank, $bloodRequest, $myOffer);

            return $entry;
        });
    }

    /**
     * Format all offers on a broadcast request for the patient tracking UI & live JSON polling.
     *
     * @return array<int, array<string, mixed>>
     */
    public function formatOffersForPatient(BloodRequest $bloodRequest): array
    {
        return $bloodRequest->offers
            ->filter(fn (BloodRequestOffer $offer): bool => in_array($offer->status, ['offered', 'selected'], true))
            ->values()
            ->map(fn (BloodRequestOffer $offer): array => $this->formatSingleOffer($offer, $bloodRequest))
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function buildBankItemBlueprints(
        BloodBank $loadedBank,
        BloodRequest $bloodRequest,
        ?BloodRequestOffer $myOffer
    ): array {
        $existingMap = collect($myOffer?->item_offers ?? [])->keyBy('request_item_id');
        $blueprints = [];

        foreach ($bloodRequest->items as $item) {
            $product = $item->bloodProduct;
            if ($product === null) {
                continue;
            }

            $preview = BookingItemPricer::previewForProduct($loadedBank, $product, $item->blood_type);
            $defaultOptions = $this->buildDefaultOptions($preview, (int) $product->base_price);
            $savedItem = (array) ($existingMap->get($item->id) ?? []);
            $options = $this->mergeSavedOptions($defaultOptions, (array) ($savedItem['options'] ?? []));

            $blueprints[] = [
                'request_item_id' => $item->id,
                'blood_product_id' => $item->blood_product_id,
                'product_label' => $product->short_label,
                'unit' => $product->unit,
                'blood_type' => $item->blood_type,
                'bags' => (int) $item->bags,
                'term_text' => (string) ($savedItem['term_text'] ?? $preview['term_text']),
                'options' => $options,
            ];
        }

        return $blueprints;
    }

    /**
     * @param  array{min_price: int, tiers: array<int, array<string, mixed>>, term_text: string}  $preview
     * @return array<int, array<string, mixed>>
     */
    protected function buildDefaultOptions(array $preview, int $fallbackBasePrice): array
    {
        if ($preview['tiers'] !== []) {
            return array_map(fn (array $tier): array => [
                'tier_id' => $tier['id'] ?? null,
                'title' => (string) $tier['title'],
                'price_per_bag' => (int) $tier['price'],
                'donors_per_bag' => (int) $tier['donors_per_bag'],
                'donor_scope' => (string) $tier['donor_scope'],
                'donor_label' => (string) $tier['donor_label'],
                'checked' => true,
            ], $preview['tiers']);
        }

        return [[
            'tier_id' => null,
            'title' => 'السعر الأساسي',
            'price_per_bag' => max(0, $fallbackBasePrice),
            'donors_per_bag' => 0,
            'donor_scope' => 'none',
            'donor_label' => 'بدون متبرعين',
            'checked' => true,
        ]];
    }

    /**
     * @param  array<int, array<string, mixed>>  $defaults
     * @param  array<int, array<string, mixed>>  $saved
     * @return array<int, array<string, mixed>>
     */
    protected function mergeSavedOptions(array $defaults, array $saved): array
    {
        if ($saved === []) {
            return $defaults;
        }

        $savedByTitle = [];
        foreach ($saved as $row) {
            $key = (string) ($row['tier_id'] ?? $row['title'] ?? '');
            $savedByTitle[$key] = $row;
        }

        return array_map(function (array $opt) use ($savedByTitle): array {
            $key = (string) ($opt['tier_id'] ?? $opt['title'] ?? '');
            if (isset($savedByTitle[$key])) {
                $opt['price_per_bag'] = (int) ($savedByTitle[$key]['price_per_bag'] ?? $opt['price_per_bag']);
                $opt['checked'] = true;

                return $opt;
            }

            $opt['checked'] = false;

            return $opt;
        }, $defaults);
    }

    /**
     * @return array<string, mixed>
     */
    protected function formatSingleOffer(BloodRequestOffer $offer, BloodRequest $bloodRequest): array
    {
        $savedList = collect($offer->item_offers ?? []);
        $items = [];

        foreach ($bloodRequest->items as $reqItem) {
            $matched = $savedList->first(
                fn (array $row): bool => (int) ($row['request_item_id'] ?? 0) === $reqItem->id
                    || ((int) ($row['blood_product_id'] ?? 0) === $reqItem->blood_product_id
                        && (string) ($row['blood_type'] ?? '') === $reqItem->blood_type)
            );
            $options = $this->extractPatientOptions((array) ($matched ?? []), (int) ($reqItem->bloodProduct?->base_price ?? 0));

            $items[] = [
                'request_item_id' => $reqItem->id,
                'product_label' => $reqItem->bloodProduct?->short_label ?? 'مشتق',
                'unit' => $reqItem->bloodProduct?->unit ?? 'كيس',
                'blood_type' => $reqItem->blood_type,
                'bags' => (int) $reqItem->bags,
                'term_text' => (string) ($matched['term_text'] ?? ''),
                'options' => $options,
            ];
        }

        $bank = $offer->bloodBank;
        $lat = $bank?->lat ?? $bank?->city?->lat;
        $lng = $bank?->lng ?? $bank?->city?->lng;
        $bankName = $bank?->name ?? 'بنك الدم';
        $bankCity = $bank?->city?->name ?? '-';
        $mapUrl = ($lat !== null && $lng !== null)
            ? 'https://www.google.com/maps?q=' . $lat . ',' . $lng
            : 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($bankName . ' ' . $bankCity);

        return [
            'id' => $offer->id,
            'status' => $offer->status,
            'eta_minutes' => (int) $offer->eta_minutes,
            'note' => (string) ($offer->note ?? ''),
            'created_ago' => $offer->updated_at?->diffForHumans() ?? 'الآن',
            'bank_name' => $bankName,
            'bank_hospital' => (string) ($bank?->hospital_name ?? ''),
            'bank_kind_label' => match ($bank?->kind ?? 'hospital') {
                'center' => 'مركز نقل دم',
                'bank' => 'بنك دم',
                default => 'مستشفى',
            },
            'bank_city' => $bankCity,
            'bank_address' => (string) ($bank?->address ?? 'غير محدد'),
            'bank_phone' => (string) ($bank?->phone ?? ''),
            'bank_hours' => (string) ($bank?->hours ?? '24 ساعة'),
            'bank_terms' => (string) ($bank?->terms_text ?? ''),
            'bank_map_url' => $mapUrl,
            'bank_verified' => (bool) ($bank?->is_verified ?? false),
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $matched
     * @return array<int, array<string, mixed>>
     */
    protected function extractPatientOptions(array $matched, int $fallbackBasePrice): array
    {
        $rawOptions = isset($matched['options']) && is_array($matched['options']) ? $matched['options'] : [];

        if ($rawOptions !== []) {
            return array_values(array_map(fn (array $opt): array => [
                'tier_id' => $opt['tier_id'] ?? null,
                'title' => (string) ($opt['title'] ?? 'خيار الشراء'),
                'price_per_bag' => max(0, (int) ($opt['price_per_bag'] ?? 0)),
                'donors_per_bag' => max(0, (int) ($opt['donors_per_bag'] ?? 0)),
                'donor_scope' => (string) ($opt['donor_scope'] ?? 'none'),
                'donor_label' => (string) ($opt['donor_label'] ?? BookingItemPricer::formatDonorLabel(
                    max(0, (int) ($opt['donors_per_bag'] ?? 0)),
                    (string) ($opt['donor_scope'] ?? 'none')
                )),
            ], $rawOptions));
        }

        $unitPrice = max(0, (int) ($matched['unit_price'] ?? $fallbackBasePrice));
        $donors = max(0, (int) ($matched['donors_required'] ?? 0));
        $scope = (string) ($matched['donor_scope'] ?? 'none');

        return [[
            'tier_id' => $matched['tier_id'] ?? null,
            'title' => (string) ($matched['tier_title'] ?? 'عرض البنك'),
            'price_per_bag' => $unitPrice,
            'donors_per_bag' => $donors,
            'donor_scope' => $scope,
            'donor_label' => BookingItemPricer::formatDonorLabel($donors, $scope),
        ]];
    }
}
