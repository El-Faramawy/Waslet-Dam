<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientRegisterRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'phone' => ['required', 'regex:/^01[0125][0-9]{8}$/', 'unique:patients,phone'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'blood_type' => ['nullable', 'string', Rule::in($bloodTypes)],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'hospital' => ['nullable', 'string', 'max:255'],
            'chronic_condition_ids' => ['nullable', 'array'],
            'chronic_condition_ids.*' => ['integer', 'exists:chronic_conditions,id'],
            'chronic_other' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'رقم الموبايل المصري غير صحيح (01xxxxxxxxx).',
            'phone.unique' => 'رقم الموبايل مسجّل بالفعل، يمكنك تسجيل الدخول.',
            'password.confirmed' => 'كلمتا المرور غير متطابقتين.',
        ];
    }
}
