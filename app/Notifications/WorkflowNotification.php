<?php

namespace App\Notifications;

use App\Models\ClearanceRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * One notification for every workflow event: stored in the database (the bell)
 * and, when enabled, sent by email with a button that opens the right page.
 */
class WorkflowNotification extends Notification
{
    use Queueable;

    /**
     * Title, message and button are translation keys with :placeholders, so the
     * bell shows them in the reader's current language and the e-mail is sent
     * in the recipient's saved language.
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
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if (config('clearance.mail_notifications') && filled($notifiable->email ?? null)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $r = $this->request;

        return (new MailMessage)
            ->subject(__($this->title, self::localize($this->params)))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name]))
            ->line(__($this->message, self::localize($this->params)))
            ->line('**'.__('Request number').':** '.$r->request_number)
            ->line('**'.__('Employee').':** '."{$r->employee_name} ({$r->employee_code}) · {$r->employee_department_label}")
            ->line('**'.__('Clearance reason').':** '.$r->clearance_reason->label())
            ->action(__($this->actionText), $this->url)
            ->line(__('You can also open :app at :url and search for :number.', ['app' => __(config('app.name')), 'url' => config('app.url'), 'number' => $r->request_number]))
            ->salutation('— '.__(config('app.name')));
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
