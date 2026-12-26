<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\Common;

use Illuminate\Foundation\Http\FormRequest;

class MultiDeleteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'ids' => 'العناصر المحددة',
        ];
    }
}
