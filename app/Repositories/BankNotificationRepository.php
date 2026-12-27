<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BankNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class BankNotificationRepository
{
    public function __construct(protected BankNotification $model)
    {
    }

    public function countUnread(int $bankId): int
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->whereNull('read_at')
            ->count();
    }

    /**
     * @return Collection<int, BankNotification>
     */
    public function getLatestForBank(int $bankId, int $limit = 6): Collection
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function paginateForBank(int $bankId, string $filter = 'all', int $perPage = 20): LengthAwarePaginator
    {
        $query = $this->model->newQuery()
            ->where('blood_bank_id', $bankId);

        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        if ($filter === 'read') {
            $query->whereNotNull('read_at');
        }

        return $query->latest('id')->paginate($perPage);
    }

    public function findForBank(int $id, int $bankId): ?BankNotification
    {
        return $this->model->newQuery()
            ->where('id', $id)
            ->where('blood_bank_id', $bankId)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): BankNotification
    {
        return $this->model->newQuery()->create($data);
    }

    public function markRead(BankNotification $notification): bool
    {
        if ($notification->read_at !== null) {
            return true;
        }

        return $notification->update(['read_at' => now()]);
    }

    public function markAllRead(int $bankId): int
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
