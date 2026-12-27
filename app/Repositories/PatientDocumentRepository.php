<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\PatientDocument;

class PatientDocumentRepository
{
    public function __construct(protected PatientDocument $model)
    {
    }

    public function findById(int $id): ?PatientDocument
    {
        return $this->model->newQuery()->find($id);
    }

    public function findByHash(string $sha256Hash): ?PatientDocument
    {
        return $this->model->newQuery()->where('sha256_hash', $sha256Hash)->first();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PatientDocument
    {
        return $this->model->newQuery()->create($data);
    }

    public function incrementUses(PatientDocument $document): bool
    {
        return $document->increment('uses_count') > 0;
    }
}
