<?php

namespace App\Listeners;

use App\Services\AuditLogger;
use Illuminate\Auth\Events\Login;

class RecordSignIn
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Login $event): void
    {
        $this->audit->log('auth.login', "{$event->user->name} signed in", $event->user, actor: $event->user);
    }
}
