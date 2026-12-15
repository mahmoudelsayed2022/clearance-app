<?php

namespace App\Enums;

enum ClearanceReason: string
{
    case Resignation = 'resignation';
    case Termination = 'termination';
    case Retirement = 'retirement';
    case InternalTransfer = 'internal_transfer';
    case ContractEnd = 'contract_end';

    public function label(): string
    {
        return __(match ($this) {
            self::Resignation => 'Resignation',
            self::Termination => 'Termination',
            self::Retirement => 'Retirement',
            self::InternalTransfer => 'Internal Transfer',
            self::ContractEnd => 'End of Contract',
        });
    }
}
