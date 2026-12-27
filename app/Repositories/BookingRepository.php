<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Booking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BookingRepository
{
    public function __construct(protected Booking $model)
    {
    }

    public function countAll(): int
    {
        return $this->model->newQuery()->count();
    }

    public function countPendingByBank(int $bankId): int
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->where('status', 'pending')
            ->count();
    }

    public function getAdminDataTableQuery(): Builder
    {
        return $this->model->newQuery()
            ->with(['bloodBank.city', 'city', 'items.bloodProduct', 'ratings'])
            ->latest('id');
    }

    public function getBankDataTableQuery(int $bankId): Builder
    {
        return $this->model->newQuery()
            ->with(['city', 'patient', 'items.bloodProduct', 'ratings', 'letterDocument', 'idDocument'])
            ->where('blood_bank_id', $bankId)
            ->latest('id');
    }

    public function findById(int $id): ?Booking
    {
        return $this->model->newQuery()
            ->with(['bloodBank.city', 'patient', 'city', 'items.bloodProduct', 'ratings', 'letterDocument', 'idDocument'])
            ->find($id);
    }

    public function findByCode(string $code): ?Booking
    {
        return $this->model->newQuery()
            ->with(['bloodBank.city', 'city', 'items.bloodProduct', 'ratings'])
            ->where('code', $code)
            ->first();
    }

    public function findForBank(int $id, int $bankId): ?Booking
    {
        return $this->model->newQuery()
            ->with(['items.bloodProduct', 'ratings', 'letterDocument', 'idDocument', 'patient'])
            ->where('id', $id)
            ->where('blood_bank_id', $bankId)
            ->first();
    }

    /**
     * @return Collection<int, Booking>
     */
    public function getByPatient(int $patientId): Collection
    {
        return $this->model->newQuery()
            ->with(['bloodBank.city', 'items.bloodProduct', 'ratings'])
            ->where('patient_id', $patientId)
            ->latest('id')
            ->get();
    }

    /**
     * @return Collection<int, Booking>
     */
    public function getForBankPeriod(int $bankId, ?string $fromDate = null, ?string $toDate = null): Collection
    {
        $query = $this->model->newQuery()
            ->with(['items.bloodProduct', 'patient.chronicConditions', 'ratings'])
            ->where('blood_bank_id', $bankId);

        if ($fromDate !== null && $fromDate !== '') {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate !== null && $toDate !== '') {
            $query->whereDate('created_at', '<=', $toDate);
        }

        return $query->latest('created_at')->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Booking
    {
        return $this->model->newQuery()->create($data);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function createItems(Booking $booking, array $items): void
    {
        $booking->items()->createMany($items);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Booking $booking, array $data): bool
    {
        return $booking->update($data);
    }
}
