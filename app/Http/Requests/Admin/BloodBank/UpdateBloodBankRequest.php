<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\BloodBank;

use App\Models\BloodBank;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBloodBankRequest extends FormRequest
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
        $bank = $this->route('blood_bank');
        $bankId = $bank instanceof BloodBank ? $bank->id : $bank;

        return [
            'code' => ['required', 'string', 'max:50', Rule::unique('blood_banks', 'code')->ignore($bankId)],
            'name' => ['required', 'string', 'max:255'],
            'hospital_name' => ['required', 'string', 'max:255'],
            'kind' => ['required', Rule::in(['hospital', 'bank', 'center'])],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'phone_alt' => ['nullable', 'string', 'max:30'],
            'hours' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('blood_banks', 'email')->ignore($bankId)],
            'password' => ['nullable', 'string', 'min:6'],
            'coverage_mode' => ['required', Rule::in(['gov', 'radius'])],
            'radius_km' => ['required', 'integer', 'min:5', 'max:500'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'terms_text' => ['nullable', 'string', 'max:2000'],
            'is_verified' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
