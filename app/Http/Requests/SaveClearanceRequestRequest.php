<?php

namespace App\Http\Requests;

use App\Enums\ClearanceReason;
use App\Models\Department;
use App\Support\Access;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for creating and editing a draft clearance request.
 * Authorization is checked in the controller through the policy.
 */
class SaveClearanceRequestRequest extends FormRequest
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
            'request_date' => ['required', 'date', 'before_or_equal:today'],
            'employee_code' => ['required', 'string', 'max:50'],
            'employee_name' => ['required', 'string', 'max:150'],
            'employee_department_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) {
                    $department = Department::query()->active()->with('manager')->find($value);

                    if (! $department) {
                        $fail(__('Choose an active department from the list.'));

                        return;
                    }

                    $manager = $department->manager;

                    if (! $manager || ! $manager->is_active || ! $manager->hasRole(Access::ROLE_MANAGER)) {
                        $fail(__(':department has no active manager. Ask the administrator to set one under Departments.', ['department' => $department->label]));
                    }
                },
            ],
            'clearance_reason' => ['required', Rule::enum(ClearanceReason::class)],
            'hr_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'employee_code' => __('employee ID'),
            'employee_department_id' => __('employee department'),
            'hr_notes' => __('notes'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'employee_code' => is_string($this->employee_code) ? trim($this->employee_code) : $this->employee_code,
            'employee_name' => is_string($this->employee_name) ? trim($this->employee_name) : $this->employee_name,
        ]);
    }
}
