<?php

declare(strict_types=1);

namespace App\Http\Requests\Bank\BloodRequest;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendOfferRequest extends FormRequest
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
            'eta_minutes' => ['required', 'integer', 'min:5', 'max:720'],
            'note' => ['nullable', 'string', 'max:1000'],
            'item_offers' => ['nullable', 'array'],
            'item_offers.*.blood_product_id' => ['required_with:item_offers', 'integer', 'exists:blood_products,id'],
            'item_offers.*.unit_price' => ['nullable', 'integer', 'min:0'],
            'item_offers.*.donors_required' => ['nullable', 'integer', 'min:0', 'max:20'],
            'item_offers.*.donor_scope' => ['nullable', Rule::in(['none', 'any', 'same'])],
            'item_offers.*.term' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
