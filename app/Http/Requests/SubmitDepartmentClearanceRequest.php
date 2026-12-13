<?php

namespace App\Http\Requests;

use App\Enums\ItemStatus;
use App\Models\ClearanceWorkflowTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A department's answers: every item needs Cleared, Not Applicable or
 * Issue Found; Issue Found needs an explanation. The engine checks again
 * against the task's own items inside the transaction.
 */
class SubmitDepartmentClearanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // ClearanceWorkflowTaskPolicy::process, checked in the controller
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ClearanceWorkflowTask $task */
        $task = $this->route('task');
        $rules = [
            'cycle' => ['required', 'integer'],
            'department_comment' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array'],
        ];

        foreach ($task->items()->pluck('id') as $id) {
            $rules["items.{$id}.status"] = ['required', Rule::in(array_map(fn ($s) => $s->value, ItemStatus::answers()))];
            $rules["items.{$id}.note"] = ['nullable', 'string', 'max:1000', "required_if:items.{$id}.status,".ItemStatus::IssueFound->value];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.*.status.required' => __('Choose Cleared, Not Applicable or Issue Found for every item.'),
            'items.*.note.required_if' => __('Explain the issue.'),
        ];
    }

    /**
     * @return array<int, array{status: string, note: ?string}>
     */
    public function answers(): array
    {
        return collect($this->validated('items'))
            ->map(fn ($a) => ['status' => $a['status'], 'note' => filled($a['note'] ?? null) ? trim($a['note']) : null])
            ->all();
    }
}
