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

    /**
     * @return Collection<int, ContactMessage>
     */
    public function getRecentUnread(int $limit = 5): Collection
    {
        return $this->model->newQuery()
            ->with('city')
            ->where('is_read', false)
            ->latest()
            ->take($limit)
            ->get();
    }

    public function getDataTableQuery(): Builder
    {
        return $this->model->newQuery()->with('city')->latest('id');
    }

    public function findById(int $id): ?ContactMessage
    {
        return $this->model->with('city')->find($id);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): ContactMessage
    {
        return $this->model->create($data);
    }

    public function update(ContactMessage $message, array $data): bool
    {
        return $message->update($data);
    }

    public function delete(ContactMessage $message): bool
    {
        return (bool) $message->delete();
    }

    public function deleteMultiple(array $ids): int
    {
        return $this->model->whereIn('id', $ids)->delete();
    }
}
