<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\BloodProduct;

use App\Models\BloodProduct;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBloodProductRequest extends FormRequest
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
        $product = $this->route('blood_product');
        $productId = $product instanceof BloodProduct ? $product->id : $product;

        return [
            'code' => ['required', 'string', 'max:30', Rule::unique('blood_products', 'code')->ignore($productId)],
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
