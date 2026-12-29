<?php

declare(strict_types=1);

namespace App\Http\Requests\Bank\Pricing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBankTypePricesRequest extends FormRequest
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
        $bloodTypes = ['O+', 'O-', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-'];

        return [
            'blood_product_id' => ['required', 'integer', 'exists:blood_products,id'],
            'prices' => ['required', 'array'],
            'prices.*.blood_type' => ['required', 'string', Rule::in($bloodTypes)],
            'prices.*.tier_prices' => ['nullable', 'array'],
            'prices.*.tier_prices.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
        ];
    }
}
