<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\Access;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('users.manage');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $editing */
        $editing = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($editing)],
            'employee_no' => ['nullable', 'string', 'max:50', Rule::unique('users', 'employee_no')->ignore($editing)],
            'job_title' => ['nullable', 'string', 'max:150'],
            'roles' => ['array'],
            'roles.*' => ['string', Rule::in(Access::roles())],
            'is_active' => ['boolean'],
            // Required when creating; optional when editing (blank keeps the current password).
            'password' => [$editing ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'roles' => $this->input('roles', []),
            'email' => is_string($this->email) ? strtolower(trim($this->email)) : $this->email,
            'employee_no' => $this->filled('employee_no') ? trim((string) $this->employee_no) : null,
        ]);
    }
}
