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

    /**
     * @return array{
     *     total_units: int,
     *     low_stock_alerts: int,
     *     by_type: array<string, int>,
     *     by_product: array<int, array{name: string, total: int}>
     * }
     */
    public function getInventorySummary(int $lowThreshold = 5): array
    {
        $totalUnits = (int) $this->model->newQuery()->sum('quantity');
        $lowAlerts = $this->model->newQuery()
            ->where('quantity', '>', 0)
            ->where('quantity', '<=', $lowThreshold)
            ->count();

        return [
            'total_units' => $totalUnits,
            'low_stock_alerts' => $lowAlerts,
            'by_type' => $this->sumByBloodType(),
            'by_product' => $this->sumByProduct(),
        ];
    }

    /**
     * @return array<string, int>
     */
    protected function sumByBloodType(): array
    {
        $ordered = [
            'A+' => 0,
            'A-' => 0,
            'B+' => 0,
            'B-' => 0,
            'AB+' => 0,
            'AB-' => 0,
            'O+' => 0,
            'O-' => 0,
        ];

        $rows = $this->model->newQuery()
            ->selectRaw('blood_type, SUM(quantity) as total_qty')
            ->groupBy('blood_type')
            ->get();

        foreach ($rows as $row) {
            $type = (string) $row->blood_type;
            if (array_key_exists($type, $ordered)) {
                $ordered[$type] = (int) $row->total_qty;
            }
        }

        return $ordered;
    }

    /**
     * @return array<int, array{name: string, total: int}>
     */
    protected function sumByProduct(): array
    {
        $rows = $this->model->newQuery()
            ->selectRaw('blood_products.label as product_name, SUM(blood_stocks.quantity) as total_qty')
            ->join('blood_products', 'blood_products.id', '=', 'blood_stocks.blood_product_id')
            ->groupBy('blood_products.id', 'blood_products.label')
            ->orderByDesc('total_qty')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'name' => (string) $row->product_name,
                'total' => (int) $row->total_qty,
            ];
        }

        return $result;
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
