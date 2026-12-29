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

    public function countActiveByBank(int $bankId): int
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->whereIn('status', ['pending', 'accepted'])
            ->count();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getAdminDataTableQuery(array $filters = []): Builder
    {
        $query = $this->model->newQuery()
            ->with(['bloodBank.city', 'city', 'items.bloodProduct', 'ratings']);

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['source'])) {
            $query->where('source', (string) $filters['source']);
        }

        if (! empty($filters['blood_bank_id'])) {
            $query->where('blood_bank_id', (int) $filters['blood_bank_id']);
        }

        return $query->latest('id');
    }

    /**
     * @return array<string, int|float>
     */
    public function getPlatformSummary(): array
    {
        $row = $this->model->newQuery()
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw("SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count")
            ->selectRaw("SUM(CASE WHEN status = 'accepted' THEN 1 ELSE 0 END) as accepted_count")
            ->selectRaw("SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as done_count")
            ->selectRaw("SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_count")
            ->selectRaw("SUM(CASE WHEN status = 'done' THEN total_amount ELSE 0 END) as collected_rev")
            ->selectRaw("SUM(CASE WHEN status IN ('pending', 'accepted') THEN total_amount ELSE 0 END) as expected_rev")
            ->selectRaw("SUM(CASE WHEN status = 'done' THEN total_bags ELSE 0 END) as bags_done")
            ->first();

        $total = (int) ($row->total_count ?? 0);
        $done = (int) ($row->done_count ?? 0);
        $rate = $total > 0 ? round(($done / $total) * 100, 1) : 0.0;

        return [
            'total' => $total,
            'pending' => (int) ($row->pending_count ?? 0),
            'accepted' => (int) ($row->accepted_count ?? 0),
            'done' => $done,
            'cancelled' => (int) ($row->cancelled_count ?? 0),
            'collected_revenue' => (float) ($row->collected_rev ?? 0),
            'expected_revenue' => (float) ($row->expected_rev ?? 0),
            'bags_done' => (int) ($row->bags_done ?? 0),
            'completion_rate' => $rate,
        ];
    }

    /**
     * @return Collection<int, Booking>
     */
    public function getRecent(int $limit = 6): Collection
    {
        return $this->model->newQuery()
            ->with(['bloodBank', 'city'])
            ->latest('id')
            ->limit($limit)
            ->get();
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

    /**
     * @param  array<int, string>  $codes
     * @return Collection<int, Booking>
     */
    public function getByCodesForBank(int $bankId, array $codes): Collection
    {
        if ($codes === []) {
            return new Collection();
        }

        return $this->model->newQuery()
            ->with(['city', 'patient', 'items.bloodProduct', 'letterDocument', 'idDocument'])
            ->where('blood_bank_id', $bankId)
            ->whereIn('code', $codes)
            ->get();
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
     * @param  array<int, string>  $codes
     * @return Collection<int, Booking>
     */
    public function getByPatientOrCodes(?int $patientId, array $codes): Collection
    {
        if ($patientId === null && $codes === []) {
            return new Collection();
        }

        return $this->model->newQuery()
            ->with(['bloodBank.city', 'items.bloodProduct', 'ratings'])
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
