<?php

declare(strict_types=1);

namespace App\Http\Requests\Bank\Inventory;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BatchStockRequest extends FormRequest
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
            'blood_type' => ['required', 'string', Rule::in($bloodTypes)],
            'amount' => ['required', 'integer', 'min:1', 'max:5000'],
            'mode' => ['required', Rule::in(['add', 'sub'])],
        ];
    }
}
