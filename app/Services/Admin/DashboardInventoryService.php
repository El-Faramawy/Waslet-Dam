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

        return [
            'total_cities' => $this->cityRepo->countAll(),
            'total_banks' => $bankCounts['total'],
            'active_banks' => $bankCounts['active'],
            'verified_banks' => $bankCounts['verified'],
            'total_units' => $inventory['total_units'],
            'low_stock_alerts' => $inventory['low_stock_alerts'],
            'total_products' => $this->productRepo->countAll(),
            'total_conditions' => $this->conditionRepo->countAll(),
            'stock_by_type' => $inventory['by_type'],
            'stock_by_product' => $inventory['by_product'],
            'top_banks' => $this->bankRepo->getTopByStock(5),
        ];
    }
}
