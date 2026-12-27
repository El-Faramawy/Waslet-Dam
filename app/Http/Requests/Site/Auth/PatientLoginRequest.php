<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Auth;

use Illuminate\Foundation\Http\FormRequest;

class PatientLoginRequest extends FormRequest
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
            'phone' => ['required', 'regex:/^01[0125][0-9]{8}$/'],
            'password' => ['required', 'string', 'min:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'يرجى إدخال رقم الموبايل.',
            'phone.regex' => 'رقم الموبايل المصري غير صحيح (01xxxxxxxxx).',
            'password.required' => 'يرجى إدخال كلمة المرور.',
        ];
    }
}
