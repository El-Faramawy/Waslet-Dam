<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BankTermPreset;
use Illuminate\Database\Eloquent\Collection;

class BankTermPresetRepository
{
    public function __construct(protected BankTermPreset $model)
    {
    }

    /**
     * @return Collection<int, BankTermPreset>
     */
    public function getByBank(int $bankId): Collection
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->orderBy('id')
            ->get();
    }

    public function findByIdAndBank(int $id, int $bankId): ?BankTermPreset
    {
        return $this->model->newQuery()
            ->where('id', $id)
            ->where('blood_bank_id', $bankId)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): BankTermPreset
    {
        return $this->model->newQuery()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BankTermPreset $preset, array $data): bool
    {
        return $preset->update($data);
    }

    public function delete(BankTermPreset $preset): bool
    {
        return (bool) $preset->delete();
    }
}
