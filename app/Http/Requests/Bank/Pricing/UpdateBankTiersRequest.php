<?php

declare(strict_types=1);

namespace App\Http\Requests\Bank\Pricing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBankTiersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'blood_product_id' => ['required', 'integer', 'exists:blood_products,id'],
            'tiers' => ['present', 'array', 'max:10'],
            'tiers.*.id' => ['nullable', 'integer'],
            'tiers.*.title' => ['required', 'string', 'max:255'],
            'tiers.*.badge' => ['nullable', 'string', 'max:60'],
            'tiers.*.price_per_bag' => ['required', 'integer', 'min:0'],
            'tiers.*.donors_per_bag' => ['nullable', 'integer', 'min:0', 'max:10'],
            'tiers.*.donor_scope' => ['required', Rule::in(['none', 'any', 'same'])],
        ];
    }
}
