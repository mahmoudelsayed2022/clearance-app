<?php

namespace App\Listeners;

use App\Services\AuditLogger;
use Illuminate\Auth\Events\Failed;

class RecordFailedSignIn
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function handle(Failed $event): void
    {
        $email = (string) ($event->credentials['email'] ?? '');
        $this->audit->log('auth.failed', "Failed sign-in for {$email}", $event->user, new: ['email' => $email]);
    }
}
