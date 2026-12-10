<?php

namespace App\Http\Requests\Admin;

use App\Enums\ApprovalMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveWorkflowConfigurationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('workflow.configure');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'order' => ['required', 'array', 'min:1'],
            'order.*' => ['integer', 'distinct', Rule::exists('departments', 'id')],
            'steps' => ['required', 'array'],
            'steps.*.participates' => ['boolean'],
            'steps.*.approval_mode' => ['required', Rule::enum(ApprovalMode::class)],
            'steps.*.users' => ['array'],
            'steps.*.users.*' => ['integer', 'distinct', Rule::exists('users', 'id')],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Steps in the order chosen on screen.
     *
     * @return array<int, array{department_id: int, participates: bool, approval_mode: string, users: array<int, int>}>
     */
    public function steps(): array
    {
        $steps = $this->validated('steps');

        return collect($this->validated('order'))
            ->map(fn ($departmentId) => [
                'department_id' => (int) $departmentId,
                'participates' => (bool) ($steps[$departmentId]['participates'] ?? false),
                'approval_mode' => $steps[$departmentId]['approval_mode'] ?? ApprovalMode::Any->value,
                'users' => array_map('intval', $steps[$departmentId]['users'] ?? []),
            ])
            ->values()
            ->all();
    }
}
