<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\BloodProduct;

use Illuminate\Foundation\Http\FormRequest;

class StoreBloodProductRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:30', 'unique:blood_products,code'],
            'label' => ['required', 'string', 'max:255'],
            'label_en' => ['required', 'string', 'max:100'],
            'short_label' => ['required', 'string', 'max:60'],
            'unit' => ['required', 'string', 'max:30'],
            'group' => ['required', 'string', 'max:30'],
            'icon' => ['nullable', 'string', 'max:60'],
            'base_price' => ['required', 'integer', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
