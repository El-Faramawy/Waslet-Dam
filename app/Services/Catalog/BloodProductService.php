<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\BloodProduct;
use App\Repositories\BloodProductRepository;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\DataTables;

class BloodProductService
{
    public function __construct(protected BloodProductRepository $productRepository)
    {
    }

    public function getDataTable(): JsonResponse
    {
        $query = $this->productRepository->getDataTableQuery();

        return DataTables::of($query)
            ->addColumn('checkbox', fn (BloodProduct $product): string => tableCheckbox($product->id))
            ->editColumn('code', fn (BloodProduct $product): string => e($product->code))
            ->editColumn('label', fn (BloodProduct $product): string => e($product->label))
            ->editColumn('label_en', fn (BloodProduct $product): string => e($product->label_en))
            ->editColumn('unit', fn (BloodProduct $product): string => e($product->unit))
            ->editColumn('base_price', fn (BloodProduct $product): string => number_format($product->base_price) . ' ج')
            ->addColumn('status', fn (BloodProduct $product): string => tableStatus((bool) $product->is_active))
            ->addColumn('action', fn (BloodProduct $product): string => tableAction($product->id, true, true))
            ->escapeColumns([])
            ->make(true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): BloodProduct
    {
        $data['icon'] = $data['icon'] ?? 'bi-droplet-fill';
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $this->productRepository->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BloodProduct $product, array $data): bool
    {
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $this->productRepository->update($product, $data);
    }

    public function delete(BloodProduct $product): bool
    {
        return $this->productRepository->delete($product);
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteMultiple(array $ids): int
    {
        return $this->productRepository->deleteMultiple($ids);
    }
}
