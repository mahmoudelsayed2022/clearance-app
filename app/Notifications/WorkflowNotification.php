<?php

namespace App\Notifications;

use App\Models\ClearanceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * One notification for every workflow event, shown in the bell with a link
 * that opens the right page.
 */
class WorkflowNotification extends Notification
{
    use Queueable;

    /**
     * Title, message and button are translation keys with :placeholders, so the
     * bell shows them in the reader's current language.
     *
     * @param  string  $kind  short key, e.g. approval_needed, task_ready, issue_raised
     * @param  string  $title  e.g. "Approval needed: :number"
     * @param  string  $message  what happened and what is expected of the reader
     * @param  array<string, string|null>  $params  values for the placeholders
     * @param  string  $url  absolute link to the page where the reader acts
     * @param  string  $actionText  button label
     * @param  bool  $actionRequired  true when the reader has to do something
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        public readonly string $message,
        public readonly array $params,
        public readonly string $url,
        public readonly string $actionText,
        public readonly ClearanceRequest $request,
        public readonly bool $actionRequired = true,
    ) {}

    /**
     * Text of a stored notification (its database "data") in the current language.
     *
     * @param  array<string, mixed>  $data
     */
    public static function text(array $data, string $field, string $default = ''): string
    {
        $value = $data[$field] ?? null;

        return $value === null ? __($default) : __($value, self::localize($data['params'] ?? []));
    }

    /**
     * In Arabic, use the Arabic copy of a value (e.g. department_ar) when there is one.
     *
     * @param  array<string, string|null>  $params
     * @return array<string, string|null>
     */
    public static function localize(array $params): array
    {
        foreach ($params as $key => $value) {
            if (str_ends_with($key, '_ar')) {
                unset($params[$key]);
                if (app()->getLocale() === 'ar' && filled($value)) {
                    $params[substr($key, 0, -3)] = $value;
                }
            }
        }

        return $params;
    }

    /**
     * In-app only (the bell); the workflow sends no e-mails.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'message' => $this->message,
            'params' => $this->params,
            'url' => $this->url,
            'action_text' => $this->actionText,
            'action_required' => $this->actionRequired,
            'request_id' => $this->request->id,
            'request_number' => $this->request->request_number,
            'employee_name' => $this->request->employee_name,
        ];
    }
}
