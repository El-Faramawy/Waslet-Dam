<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BloodRequestOffer;
use Illuminate\Database\Eloquent\Collection;

class BloodRequestOfferRepository
{
    public function __construct(protected BloodRequestOffer $model)
    {
    }

    public function findById(int $id): ?BloodRequestOffer
    {
        return $this->model->newQuery()
            ->with(['bloodRequest.items.bloodProduct', 'bloodBank'])
            ->find($id);
    }

    public function findForBank(int $requestId, int $bankId): ?BloodRequestOffer
    {
        return $this->model->newQuery()
            ->where('blood_request_id', $requestId)
            ->where('blood_bank_id', $bankId)
            ->first();
    }

    /**
     * @return Collection<int, BloodRequestOffer>
     */
    public function getByRequest(int $requestId): Collection
    {
        return $this->model->newQuery()
            ->with('bloodBank.city')
            ->where('blood_request_id', $requestId)
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertOffer(int $requestId, int $bankId, array $attributes): BloodRequestOffer
    {
        return $this->model->newQuery()->updateOrCreate(
            [
                'blood_request_id' => $requestId,
                'blood_bank_id' => $bankId,
            ],
            $attributes
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(BloodRequestOffer $offer, array $data): bool
    {
        return $offer->update($data);
    }

    public function markOthersNotSelected(int $requestId, int $selectedOfferId): int
    {
        return $this->model->newQuery()
            ->where('blood_request_id', $requestId)
            ->where('id', '!=', $selectedOfferId)
            ->where('status', 'offered')
            ->update(['status' => 'not_selected']);
    }
}
