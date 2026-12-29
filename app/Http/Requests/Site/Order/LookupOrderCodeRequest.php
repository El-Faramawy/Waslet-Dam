<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Order;

use Illuminate\Foundation\Http\FormRequest;

class LookupOrderCodeRequest extends FormRequest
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
            'code' => ['required', 'string', 'min:4', 'max:30'],
        ];
    }
}
