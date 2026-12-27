<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BankActivityLog;
use Illuminate\Database\Eloquent\Collection;

class BankActivityLogRepository
{
    public function __construct(protected BankActivityLog $model)
    {
    }

    /**
     * @return Collection<int, BankActivityLog>
     */
    public function getLatestForBank(int $bankId, int $limit = 30): Collection
    {
        return $this->model->newQuery()
            ->where('blood_bank_id', $bankId)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function createLog(int $bankId, string $type, string $message): BankActivityLog
    {
        return $this->model->newQuery()->create([
            'blood_bank_id' => $bankId,
            'type' => $type,
            'message' => $message,
        ]);
    }
}
