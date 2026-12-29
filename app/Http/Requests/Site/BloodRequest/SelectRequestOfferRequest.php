<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\BloodRequest;

use Illuminate\Foundation\Http\FormRequest;

class SelectRequestOfferRequest extends FormRequest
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
            'offer_id' => ['required', 'integer', 'exists:blood_request_offers,id'],
            'selected_options' => ['nullable', 'array'],
            'selected_options.*' => ['integer', 'min:0'],
        ];
    }
}
