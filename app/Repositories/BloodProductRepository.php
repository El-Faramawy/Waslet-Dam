<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BloodProduct;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BloodProductRepository
{
    public function __construct(protected BloodProduct $model)
    {
    }

    public function countAll(): int
    {
        return $this->model->newQuery()->count();
    }

    public function getDataTableQuery(): Builder
    {
        return $this->model->newQuery()->orderBy('sort_order')->latest('id');
    }

    public function findById(int $id): ?BloodProduct
    {
        return $this->model->newQuery()->find($id);
    }

    public function findByCode(string $code): ?BloodProduct
    {
        return $this->model->newQuery()->where('code', $code)->first();
    }

    /**
     * @return Collection<int, BloodProduct>
     */
    public function getAllActive(): Collection
    {
        return $this->model->newQuery()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): BloodProduct
    {
        return $this->model->newQuery()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BloodProduct $product, array $data): bool
    {
        return $product->update($data);
    }

    public function delete(BloodProduct $product): bool
    {
        return (bool) $product->delete();
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteMultiple(array $ids): int
    {
        return $this->model->newQuery()->whereIn('id', $ids)->delete();
    }
}
