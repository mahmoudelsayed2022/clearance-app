<?php

namespace App\Listeners;

use App\Services\AuditLogger;
use Illuminate\Auth\Events\Logout;

class RecordSignOut
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Logout $event): void
    {
        if ($event->user) {
            $this->audit->log('auth.logout', "{$event->user->name} signed out", $event->user, actor: $event->user);
        }
    }
}
