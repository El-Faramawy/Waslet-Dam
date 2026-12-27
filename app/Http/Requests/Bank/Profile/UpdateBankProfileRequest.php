<?php

declare(strict_types=1);

namespace App\Http\Requests\Bank\Profile;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBankProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'hospital_name' => ['required', 'string', 'max:255'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'phone_alt' => ['nullable', 'string', 'max:30'],
            'hours' => ['required', 'string', 'max:255'],
            'terms_text' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
