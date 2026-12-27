<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BloodBank;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BloodBankRepository
{
    public function __construct(protected BloodBank $model)
    {
    }

    public function countAll(bool $onlyActive = false): int
    {
        $query = $this->model->newQuery();

        if ($onlyActive) {
            $query->where('is_active', true);
        }

        return $query->count();
    }

    public function getDataTableQuery(): Builder
    {
        return $this->model->newQuery()
            ->with('city')
            ->withSum('stocks as total_units', 'quantity')
            ->latest('id');
    }

    public function findById(int $id): ?BloodBank
    {
        return $this->model->newQuery()->find($id);
    }

    public function findWithRelations(int $id): ?BloodBank
    {
        return $this->model->newQuery()
            ->with([
                'city',
                'coveredCities',
                'stocks.bloodProduct',
                'pricingTiers',
                'termPresets',
                'typeRules.termPreset',
                'typePrices',
            ])
            ->find($id);
    }

    public function findByLogin(string $identifier): ?BloodBank
    {
        return $this->model->newQuery()
            ->where('email', $identifier)
            ->orWhere('code', $identifier)
            ->first();
    }

    /**
     * @return Collection<int, BloodBank>
     */
    public function getActiveWithCatalog(): Collection
    {
        return $this->model->newQuery()
            ->with([
                'city',
                'coveredCities',
                'stocks.bloodProduct',
                'pricingTiers',
                'termPresets',
                'typeRules.termPreset',
                'typePrices',
            ])
            ->where('is_active', true)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): BloodBank
    {
        return $this->model->newQuery()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BloodBank $bank, array $data): bool
    {
        return $bank->update($data);
    }

    /**
     * @param  array<int, int>  $cityIds
     */
    public function syncCoveredCities(BloodBank $bank, array $cityIds): void
    {
        $bank->coveredCities()->sync($cityIds);
    }

    public function delete(BloodBank $bank): bool
    {
        return (bool) $bank->delete();
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteMultiple(array $ids): int
    {
        return $this->model->newQuery()->whereIn('id', $ids)->delete();
    }
}
