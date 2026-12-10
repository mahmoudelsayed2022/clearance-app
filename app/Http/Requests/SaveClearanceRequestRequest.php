<?php

namespace App\Http\Requests;

use App\Enums\ClearanceReason;
use App\Models\User;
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
            'employee_department' => ['required', 'string', 'max:150'],
            'clearance_reason' => ['required', Rule::enum(ClearanceReason::class)],
            'reporting_manager_id' => [
                'required',
                'integer',
                function (string $attribute, mixed $value, Closure $fail) {
                    $isManager = User::query()
                        ->active()
                        ->role(Access::ROLE_MANAGER)
                        ->whereKey($value)
                        ->exists();

                    if (! $isManager) {
                        $fail('Choose an active user with the Reporting Manager role.');
                    }
                },
            ],
            'hr_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'employee_code' => 'employee ID',
            'reporting_manager_id' => 'reporting manager',
            'hr_notes' => 'notes',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'employee_code' => is_string($this->employee_code) ? trim($this->employee_code) : $this->employee_code,
            'employee_name' => is_string($this->employee_name) ? trim($this->employee_name) : $this->employee_name,
            'employee_department' => is_string($this->employee_department) ? trim($this->employee_department) : $this->employee_department,
        ]);
    }
}
