<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Repositories\BloodBankRepository;
use App\Repositories\BloodProductRepository;
use App\Repositories\BloodStockRepository;
use App\Repositories\ChronicConditionRepository;
use App\Repositories\CityRepository;

class DashboardInventoryService
{
    public function __construct(
        protected BloodBankRepository $bankRepo,
        protected BloodProductRepository $productRepo,
        protected BloodStockRepository $stockRepo,
        protected ChronicConditionRepository $conditionRepo,
        protected CityRepository $cityRepo
    ) {
    }

    /**
     * Compile medical network and blood inventory metrics for the admin dashboard.
     *
     * @return array<string, mixed>
     */
    public function getInventoryStats(): array
    {
        $bankCounts = $this->bankRepo->getCounts();
        $inventory = $this->stockRepo->getInventorySummary(5);
        $totalUnits = max(0, (int) ($inventory['total_units'] ?? 0));
        $stockByProduct = array_map(function (array $row) use ($totalUnits): array {
            $qty = (int) ($row['total'] ?? 0);
            $percent = $totalUnits > 0 ? round(($qty / $totalUnits) * 100, 1) : 0;

            return array_merge($row, [
                'total' => $qty,
                'percent' => $percent,
                'bar_width' => min(100, max(2, $percent)),
            ]);
        }, $inventory['by_product'] ?? []);

        return [
            'total_cities' => $this->cityRepo->countAll(),
            'total_banks' => $bankCounts['total'],
            'active_banks' => $bankCounts['active'],
            'verified_banks' => $bankCounts['verified'],
            'total_units' => $totalUnits,
            'low_stock_alerts' => $inventory['low_stock_alerts'],
            'total_products' => $this->productRepo->countAll(),
            'total_conditions' => $this->conditionRepo->countAll(),
            'stock_by_type' => $inventory['by_type'],
            'stock_by_product' => $stockByProduct,
            'top_banks' => $this->bankRepo->getTopByStock(5),
        ];
    }
}
