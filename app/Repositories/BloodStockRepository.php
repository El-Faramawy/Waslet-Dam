<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BloodStock;
use Illuminate\Database\Eloquent\Collection;

class BloodStockRepository
{
    public function __construct(protected BloodStock $model)
    {
    }

    public function sumAllUnits(): int
    {
        return (int) $this->model->newQuery()->sum('quantity');
    }

    public function sumByBank(int $bankId): int
    {
        return (int) $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->sum('quantity');
    }

    /**
     * @return Collection<int, BloodStock>
     */
    public function getByBank(int $bankId): Collection
    {
        return $this->model->newQuery()
            ->with('bloodProduct')
            ->where('blood_bank_id', $bankId)
            ->get();
    }

    public function findForUpdate(int $bankId, int $productId, string $bloodType): ?BloodStock
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->where('blood_product_id', $productId)
            ->where('blood_type', $bloodType)
            ->lockForUpdate()
            ->first();
    }

    public function upsertQuantity(int $bankId, int $productId, string $bloodType, int $quantity): BloodStock
    {
        return $this->model->newQuery()->updateOrCreate(
            [
                'blood_bank_id' => $bankId,
                'blood_product_id' => $productId,
                'blood_type' => $bloodType,
            ],
            ['quantity' => max(0, $quantity)]
        );
    }

    public function updateQuantity(BloodStock $stock, int $quantity): bool
    {
        return $stock->update(['quantity' => max(0, $quantity)]);
    }

    public function decrement(BloodStock $stock, int $amount): bool
    {
        return $stock->decrement('quantity', $amount) > 0;
    }

    public function increment(BloodStock $stock, int $amount): bool
    {
        return $stock->increment('quantity', $amount) > 0;
    }
}
