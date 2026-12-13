<?php

namespace App\Http\Requests\Admin;

use App\Models\Department;
use App\Models\DepartmentClearanceItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDepartmentItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('items.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Department $department */
        $department = $this->route('department');
        /** @var DepartmentClearanceItem|null $item */
        $item = $this->route('item');

        return [
            'name' => [
                'required', 'string', 'max:150',
                Rule::unique('department_clearance_items', 'name')->where('department_id', $department->id)->ignore($item),
            ],
            'name_ar' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_mandatory' => ['boolean'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->name),
            'is_mandatory' => $this->boolean('is_mandatory'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }
}
