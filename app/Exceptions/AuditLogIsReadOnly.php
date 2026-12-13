<?php

namespace App\Exceptions;

use LogicException;

class AuditLogIsReadOnly extends LogicException
{
    public function __construct()
    {
        parent::__construct('The audit log is read-only: entries cannot be changed or deleted.');
    }
}
