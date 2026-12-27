<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\PatientNotification;
use Illuminate\Database\Eloquent\Collection;

class PatientNotificationRepository
{
    public function __construct(protected PatientNotification $model)
    {
    }

    /**
     * @return Collection<int, PatientNotification>
     */
    public function getForPatient(int $patientId, int $limit = 20): Collection
    {
        return $this->model->newQuery()
            ->where('patient_id', $patientId)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PatientNotification
    {
        return $this->model->newQuery()->create($data);
    }

    public function markAllRead(int $patientId): int
    {
        return $this->model->newQuery()
            ->where('patient_id', $patientId)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
