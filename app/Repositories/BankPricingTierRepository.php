<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BankPricingTier;
use Illuminate\Database\Eloquent\Collection;

class BankPricingTierRepository
{
    public function __construct(protected BankPricingTier $model)
    {
    }

    /**
     * @return Collection<int, BankPricingTier>
     */
    public function getByBank(int $bankId): Collection
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->orderBy('blood_product_id')
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @return Collection<int, BankPricingTier>
     */
    public function getByBankAndProduct(int $bankId, int $productId): Collection
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->where('blood_product_id', $productId)
            ->orderBy('sort_order')
            ->get();
    }

    public function findByIdAndBank(int $id, int $bankId): ?BankPricingTier
    {
        return $this->model->newQuery()
            ->where('id', $id)
            ->where('blood_bank_id', $bankId)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): BankPricingTier
    {
        return $this->model->newQuery()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BankPricingTier $tier, array $data): bool
    {
        return $tier->update($data);
    }

    public function delete(BankPricingTier $tier): bool
    {
        return (bool) $tier->delete();
    }

    /**
     * @param  array<int, int>  $keepIds
     */
    public function deleteMissing(int $bankId, int $productId, array $keepIds): int
    {
        $query = $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->where('blood_product_id', $productId);

        if ($keepIds !== []) {
            $query->whereNotIn('id', $keepIds);
        }

        return $query->delete();
    }
}
