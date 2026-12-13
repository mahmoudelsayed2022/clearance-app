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
     * @param  string  $kind  short key, e.g. approval_needed, task_ready, issue_raised
     * @param  string  $title  one line, e.g. "Approval needed: CLR-2026-00001"
     * @param  string  $message  what happened and what is expected of the reader
     * @param  string  $url  absolute link to the page where the reader acts
     * @param  string  $actionText  button label
     * @param  bool  $actionRequired  true when the reader has to do something
     */
    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        public readonly string $message,
        public readonly string $url,
        public readonly string $actionText,
        public readonly ClearanceRequest $request,
        public readonly bool $actionRequired = true,
    ) {}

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
            ->subject($this->title)
            ->greeting("Hello {$notifiable->name},")
            ->line($this->message)
            ->line("**Request number:** {$r->request_number}")
            ->line("**Employee:** {$r->employee_name} ({$r->employee_code}) · {$r->employee_department}")
            ->line('**Clearance reason:** '.$r->clearance_reason->label())
            ->action($this->actionText, $this->url)
            ->line('You can also open '.config('app.name').' at '.config('app.url').' and search for '.$r->request_number.'.')
            ->salutation('— '.config('app.name'));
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
            'url' => $this->url,
            'action_text' => $this->actionText,
            'action_required' => $this->actionRequired,
            'request_id' => $this->request->id,
            'request_number' => $this->request->request_number,
            'employee_name' => $this->request->employee_name,
        ];
    }
}
