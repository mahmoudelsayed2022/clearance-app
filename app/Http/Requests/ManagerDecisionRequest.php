<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Manager approves or rejects. Handover YES/NO is required to approve;
 * a comment is required to reject, and when handover is NO.
 */
class ManagerDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // checked by ClearanceRequestPolicy::decide in the controller
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'handover' => ['required_if:decision,approve', 'nullable', Rule::in(['yes', 'no'])],
            'comment' => [
                Rule::requiredIf(fn () => $this->input('decision') === 'reject' || $this->input('handover') === 'no'),
                'nullable', 'string', 'max:2000',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'handover.required_if' => __('Choose whether the employee has completed the handover.'),
            'comment.required' => $this->input('decision') === 'reject'
                ? __('Explain why you are rejecting the request.')
                : __('Explain what is missing from the handover.'),
        ];
    }

    public function handover(): ?bool
    {
        return match ($this->validated('handover')) {
            'yes' => true,
            'no' => false,
            default => null,
        };
    }
}
