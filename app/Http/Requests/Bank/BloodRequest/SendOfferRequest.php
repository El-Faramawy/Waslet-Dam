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
            'item_offers' => ['required', 'array', 'min:1'],
            'item_offers.*.request_item_id' => ['required', 'integer'],
            'item_offers.*.blood_product_id' => ['required', 'integer', 'exists:blood_products,id'],
            'item_offers.*.blood_type' => ['required', 'string', 'max:10'],
            'item_offers.*.bags' => ['required', 'integer', 'min:1', 'max:50'],
            'item_offers.*.term_text' => ['nullable', 'string', 'max:1000'],
            'item_offers.*.options' => ['required', 'array', 'min:1'],
            'item_offers.*.options.*.tier_id' => ['nullable', 'integer'],
            'item_offers.*.options.*.title' => ['required', 'string', 'max:150'],
            'item_offers.*.options.*.price_per_bag' => ['required', 'integer', 'min:0', 'max:100000'],
            'item_offers.*.options.*.donors_per_bag' => ['required', 'integer', 'min:0', 'max:20'],
            'item_offers.*.options.*.donor_scope' => ['required', Rule::in(['none', 'any', 'same'])],
            'item_offers.*.options.*.donor_label' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'item_offers.required' => 'يجب تحديد خيار واحد على الأقل لكل مشتق مطلوب.',
            'item_offers.*.options.required' => 'يجب اختيار خيار شراء واحد على الأقل لكل بند في الطلب.',
            'item_offers.*.options.min' => 'يجب اختيار خيار شراء واحد على الأقل لكل بند في الطلب.',
        ];
    }
}
