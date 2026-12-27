<?php

declare(strict_types=1);

namespace App\Http\Requests\Bank\Booking;

use Illuminate\Foundation\Http\FormRequest;

class RatePatientRequest extends FormRequest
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
            'score' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:300'],
        ];
    }
}
