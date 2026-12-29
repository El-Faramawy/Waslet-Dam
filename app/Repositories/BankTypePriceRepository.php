<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BankTypePrice;
use Illuminate\Database\Eloquent\Collection;

class BankTypePriceRepository
{
    public function __construct(protected BankTypePrice $model)
    {
    }

    /**
     * @return Collection<int, BankTypePrice>
     */
    public function getByBank(int $bankId): Collection
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->get();
    }

    public function findPrice(int $bankId, int $productId, string $bloodType): ?BankTypePrice
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->where('blood_product_id', $productId)
            ->where('blood_type', $bloodType)
            ->first();
    }

    public function upsertPrice(int $bankId, int $productId, string $bloodType, int $price): BankTypePrice
    {
        return $this->model->newQuery()->updateOrCreate(
            [
                'blood_bank_id' => $bankId,
                'blood_product_id' => $productId,
                'blood_type' => $bloodType,
            ],
            ['price' => max(0, $price)]
        );
    }

    /**
     * @param  array<string, int>  $tierPrices
     */
    public function upsertTierPrices(
        int $bankId,
        int $productId,
        string $bloodType,
        array $tierPrices
    ): BankTypePrice {
        return $this->model->newQuery()->updateOrCreate(
            [
                'blood_bank_id' => $bankId,
                'blood_product_id' => $productId,
                'blood_type' => $bloodType,
            ],
            ['tier_prices' => $tierPrices !== [] ? $tierPrices : null]
        );
    }
}
