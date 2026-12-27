<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\BloodRequest;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBloodRequestRequest extends FormRequest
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
            'patient_name' => ['required', 'string', 'min:3', 'max:150'],
            'phone' => ['required', 'regex:/^01[0125][0-9]{8}$/'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'hospital' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'location_label' => ['nullable', 'string', 'max:255'],
            'urgency' => ['required', Rule::in(['normal', 'urgent'])],
            'letter_file' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'id_file' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.blood_product_id' => ['required', 'integer', 'exists:blood_products,id'],
            'items.*.blood_type' => ['required', 'string', Rule::in($bloodTypes)],
            'items.*.bags' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }
}
