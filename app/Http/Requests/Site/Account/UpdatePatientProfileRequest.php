<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Account;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePatientProfileRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'national_id' => ['nullable', 'digits:14'],
            'blood_type' => ['nullable', 'string', Rule::in($bloodTypes)],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'address' => ['nullable', 'string', 'max:255'],
            'hospital' => ['nullable', 'string', 'max:255'],
            'chronic_condition_ids' => ['nullable', 'array'],
            'chronic_condition_ids.*' => ['integer', 'exists:chronic_conditions,id'],
            'chronic_other' => ['nullable', 'string', 'max:255'],
            'default_product_ids' => ['nullable', 'array'],
            'default_product_ids.*' => ['integer', 'exists:blood_products,id'],
        ];
    }
}
