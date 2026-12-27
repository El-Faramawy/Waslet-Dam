<?php

declare(strict_types=1);

namespace App\Http\Requests\Bank\Pricing;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBankPresetsRequest extends FormRequest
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
            'id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'text' => ['required', 'string', 'max:2000'],
        ];
    }
}
