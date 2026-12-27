<?php

declare(strict_types=1);

namespace App\Http\Requests\Bank\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBankCoverageRequest extends FormRequest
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
            'coverage_mode' => ['required', Rule::in(['gov', 'radius'])],
            'radius_km' => ['required', 'integer', 'min:5', 'max:500'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'covered_city_ids' => ['nullable', 'array'],
            'covered_city_ids.*' => ['integer', 'exists:cities,id'],
        ];
    }
}
