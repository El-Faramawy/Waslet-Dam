<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ContactMessageRepository
{
    public function __construct(protected ContactMessage $model)
    {
    }

    public function countAll(): int
    {
        return $this->model->newQuery()->count();
    }

    public function countUnread(): int
    {
        return $this->model->newQuery()->where('is_read', false)->count();
    }

    /**
     * @return Collection<int, ContactMessage>
     */
    public function getRecentUnread(int $limit = 5): Collection
    {
        return $this->model->newQuery()
            ->with(['city', 'bloodBank'])
            ->where('is_read', false)
            ->latest()
            ->take($limit)
            ->get();
    }

    public function getDataTableQuery(): Builder
    {
        return $this->model->newQuery()->with(['city', 'bloodBank'])->latest('id');
    }

    /**
     * @return Collection<int, ContactMessage>
     */
    public function getByBank(int $bankId): Collection
    {
        return $this->model->newQuery()
            ->where('source', 'bank')
            ->where('blood_bank_id', $bankId)
            ->latest('id')
            ->get();
    }

    public function findById(int $id): ?ContactMessage
    {
        return $this->model->newQuery()->with(['city', 'bloodBank'])->find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ContactMessage
    {
        return $this->model->newQuery()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ContactMessage $message, array $data): bool
    {
        return $message->update($data);
    }

    public function delete(ContactMessage $message): bool
    {
        return (bool) $message->delete();
    }

    /**
     * @param  array<int, int|string>  $ids
     */
    public function deleteMultiple(array $ids): int
    {
        return $this->model->newQuery()->whereIn('id', $ids)->delete();
    }
}
