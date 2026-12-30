<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BloodRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BloodRequestRepository
{
    public function __construct(protected BloodRequest $model)
    {
    }

    public function countOpen(): int
    {
        return $this->model->newQuery()->where('status', 'open')->count();
    }

    public function findById(int $id): ?BloodRequest
    {
        return $this->model->newQuery()->find($id);
    }

    public function findByCode(string $code): ?BloodRequest
    {
        return $this->model->newQuery()
            ->with([
                'city',
                'patient',
                'letterDocument',
                'idDocument',
                'items.bloodProduct',
                'offers.bloodBank.city',
                'booking.bloodBank.city',
            ])
            ->where('code', $code)
            ->first();
    }

    /**
     * @param  array<int, string>  $codes
     * @return Collection<int, BloodRequest>
     */
    public function getByCodes(array $codes): Collection
    {
        if ($codes === []) {
            return new Collection();
        }

        return $this->model->newQuery()
            ->with(['city', 'items.bloodProduct', 'letterDocument', 'idDocument'])
            ->whereIn('code', $codes)
            ->get();
    }

    /**
     * @param  array<int, string>  $codes
     * @return Collection<int, BloodRequest>
     */
    public function getByPatientOrCodes(?int $patientId, array $codes): Collection
    {
        return $this->model->newQuery()
            ->with(['city', 'items.bloodProduct', 'offers.bloodBank.city', 'booking'])
            ->where(function (Builder $query) use ($patientId, $codes): void {
                if ($patientId !== null) {
                    $query->where('patient_id', $patientId);
                }

                if ($codes !== []) {
                    $query->orWhereIn('code', $codes);
                }
            })
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, BloodRequest>
     */
    public function getOpenWithRelations(): Collection
    {
        return $this->model->newQuery()
            ->with([
                'city',
                'items.bloodProduct',
                'offers',
                'letterDocument',
                'idDocument',
            ])
            ->where('status', 'open')
            ->latest('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): BloodRequest
    {
        return $this->model->newQuery()->create($data);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createItems(BloodRequest $bloodRequest, array $items): void
    {
        $bloodRequest->items()->createMany($items);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BloodRequest $bloodRequest, array $data): bool
    {
        return $bloodRequest->update($data);
    }
}
