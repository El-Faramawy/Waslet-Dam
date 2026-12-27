<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Home;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchBanksRequest extends FormRequest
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
            'product' => ['required', 'string', 'exists:blood_products,code'],
            'blood_type' => ['required', 'string', Rule::in($bloodTypes)],
            'filter' => ['nullable', Rule::in(['nearest', 'all', 'gov'])],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'sort' => ['nullable', Rule::in(['distance', 'qty', 'price'])],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }
}
