<?php

declare(strict_types=1);

namespace App\Http\Requests\Bank\Contact;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBankTicketRequest extends FormRequest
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
        return [
            'subject' => ['required', 'string', 'max:255'],
            'priority' => ['required', Rule::in(['normal', 'urgent'])],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ];
    }
}
