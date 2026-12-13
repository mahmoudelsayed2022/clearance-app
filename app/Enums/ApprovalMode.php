<?php

namespace App\Enums;

enum ApprovalMode: string
{
    /** The first assigned user who submits completes the department task. */
    case Any = 'any';

    /** Every assigned user must sign off before the task is complete. */
    case All = 'all';

    public function label(): string
    {
        return __(match ($this) {
            self::Any => 'Any assigned user',
            self::All => 'All assigned users',
        });
    }
}
