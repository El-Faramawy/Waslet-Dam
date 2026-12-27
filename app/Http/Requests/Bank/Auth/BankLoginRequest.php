<?php

declare(strict_types=1);

namespace App\Http\Requests\Bank\Auth;

use Illuminate\Foundation\Http\FormRequest;

class BankLoginRequest extends FormRequest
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
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:4'],
            'remember' => ['nullable', 'boolean'],
        ];
    }
}
