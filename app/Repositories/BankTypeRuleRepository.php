<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\BankTypeRule;
use Illuminate\Database\Eloquent\Collection;

class BankTypeRuleRepository
{
    public function __construct(protected BankTypeRule $model)
    {
    }

    /**
     * @return Collection<int, BankTypeRule>
     */
    public function getByBank(int $bankId): Collection
    {
        return $this->model->newQuery()
            ->with('termPreset')
            ->where('blood_bank_id', $bankId)
            ->get();
    }

    public function findRule(int $bankId, int $productId, string $bloodType): ?BankTypeRule
    {
        return $this->model->newQuery()
            ->with('termPreset')
            ->where('blood_bank_id', $bankId)
            ->where('blood_product_id', $productId)
            ->where('blood_type', $bloodType)
            ->first();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function upsertRule(int $bankId, int $productId, string $bloodType, array $attributes): BankTypeRule
    {
        return $this->model->newQuery()->updateOrCreate(
            [
                'blood_bank_id' => $bankId,
                'blood_product_id' => $productId,
                'blood_type' => $bloodType,
            ],
            $attributes
        );
    }
}
