<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Builder;

class PatientRepository
{
    public function __construct(protected Patient $model)
    {
    }

    public function countAll(): int
    {
        return $this->model->newQuery()->count();
    }

    public function findById(int $id): ?Patient
    {
        return $this->model->newQuery()
            ->with(['city', 'chronicConditions', 'idDocument', 'reportDocument'])
            ->find($id);
    }

    public function findByPhone(string $phone): ?Patient
    {
        return $this->model->newQuery()->where('phone', $phone)->first();
    }

    public function getByBankQuery(int $bankId): Builder
    {
        return $this->model->newQuery()
            ->with(['city', 'chronicConditions'])
            ->whereHas('bookings', function (Builder $query) use ($bankId): void {
                $query->where('blood_bank_id', $bankId);
            })
            ->withCount([
                'bookings as bank_bookings_count' => function (Builder $query) use ($bankId): void {
                    $query->where('blood_bank_id', $bankId);
                },
            ])
            ->withSum([
                'bookings as bank_total_bags' => function (Builder $query) use ($bankId): void {
                    $query->where('blood_bank_id', $bankId)->where('status', 'done');
                },
            ], 'total_bags')
            ->withSum([
                'bookings as bank_total_amount' => function (Builder $query) use ($bankId): void {
                    $query->where('blood_bank_id', $bankId)->where('status', 'done');
                },
            ], 'total_amount');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Patient
    {
        return $this->model->newQuery()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Patient $patient, array $data): bool
    {
        return $patient->update($data);
    }

    /**
     * @param  array<int, int>  $conditionIds
     */
    public function syncConditions(Patient $patient, array $conditionIds): void
    {
        $patient->chronicConditions()->sync($conditionIds);
    }
}
