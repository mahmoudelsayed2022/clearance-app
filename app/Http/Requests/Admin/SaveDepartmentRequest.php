<?php

namespace App\Http\Requests\Admin;

use App\Models\Department;
use App\Models\User;
use App\Support\Access;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('departments.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Department|null $department */
        $department = $this->route('department');

        return [
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('departments', 'code')->ignore($department)],
            'name' => ['required', 'string', 'max:150', Rule::unique('departments', 'name')->ignore($department)],
            'name_ar' => ['nullable', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'manager_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) {
                    $ok = User::query()->active()->role(Access::ROLE_MANAGER)->whereKey($value)->exists();

                    if (! $ok) {
                        $fail('Choose an active user with the Reporting Manager role.');
                    }
                },
            ],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['code.regex' => __('Use capital letters, numbers, dashes or underscores only (e.g. IT, FIN).')];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => strtoupper(trim((string) $this->code)),
            'is_active' => $this->boolean('is_active'),
            'manager_id' => $this->filled('manager_id') ? $this->manager_id : null,
        ]);
    }
}
