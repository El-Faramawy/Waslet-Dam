<?php

declare(strict_types=1);

namespace App\Http\Requests\Site\BloodRequest;

use App\Models\Patient;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBloodRequestRequest extends FormRequest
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
        $currentUser = patient()->user();
        $hasSavedLetter = $currentUser instanceof Patient && $currentUser->report_document_id !== null;
        $hasSavedId = $currentUser instanceof Patient && $currentUser->id_document_id !== null;

        return [
            'patient_name' => ['required', 'string', 'min:3', 'max:150'],
            'phone' => ['required', 'regex:/^01[0125][0-9]{8}$/'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'hospital' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'location_label' => ['nullable', 'string', 'max:255'],
            'urgency' => ['required', Rule::in(['normal', 'urgent'])],
            'letter_file' => [$hasSavedLetter ? 'nullable' : 'required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'id_file' => [$hasSavedId ? 'nullable' : 'required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120'],
            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.blood_product_id' => ['required', 'integer', 'exists:blood_products,id'],
            'items.*.blood_type' => ['required', 'string', Rule::in($bloodTypes)],
            'items.*.bags' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'يجب إضافة بند واحد على الأقل للطلب.',
            'phone.regex' => 'رقم الموبايل المصري غير صحيح (01xxxxxxxxx).',
            'letter_file.required' => 'برجاء رفع صورة جواب المستشفى / التقرير الطبي.',
            'id_file.required' => 'برجاء رفع صورة البطاقة الشخصية.',
        ];
    }
}
