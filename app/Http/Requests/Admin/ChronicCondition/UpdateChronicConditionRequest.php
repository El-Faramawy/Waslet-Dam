<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin\ChronicCondition;

use App\Models\ChronicCondition;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChronicConditionRequest extends FormRequest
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
        $condition = $this->route('chronic_condition');
        $conditionId = $condition instanceof ChronicCondition ? $condition->id : $condition;

        return [
            'code' => ['required', 'string', 'max:40', Rule::unique('chronic_conditions', 'code')->ignore($conditionId)],
            'label' => ['required', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
