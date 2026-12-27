<?php

declare(strict_types=1);

namespace App\Http\Requests\Bank\Pricing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBankTypeRulesRequest extends FormRequest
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
            'rules' => ['required', 'array'],
            'rules.*.blood_type' => ['required', 'string', Rule::in($bloodTypes)],
            'rules.*.term_preset_id' => ['nullable', 'integer', 'exists:bank_term_presets,id'],
            'rules.*.allowed_tier_ids' => ['nullable', 'array'],
            'rules.*.allowed_tier_ids.*' => ['integer'],
            'rules.*.custom_term' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
