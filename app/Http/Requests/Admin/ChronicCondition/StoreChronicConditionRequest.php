<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\ChronicCondition;

use Illuminate\Foundation\Http\FormRequest;

class StoreChronicConditionRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:40', 'unique:chronic_conditions,code'],
            'label' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
