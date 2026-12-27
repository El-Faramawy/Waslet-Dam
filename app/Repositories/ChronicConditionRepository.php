<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ChronicCondition;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ChronicConditionRepository
{
    public function __construct(protected ChronicCondition $model)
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

    public function findById(int $id): ?ChronicCondition
    {
        return $this->model->newQuery()->find($id);
    }

    /**
     * @return Collection<int, ChronicCondition>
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
    public function create(array $data): ChronicCondition
    {
        return $this->model->newQuery()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ChronicCondition $condition, array $data): bool
    {
        return $condition->update($data);
    }

    public function delete(ChronicCondition $condition): bool
    {
        return (bool) $condition->delete();
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteMultiple(array $ids): int
    {
        return $this->model->newQuery()->whereIn('id', $ids)->delete();
    }
}
