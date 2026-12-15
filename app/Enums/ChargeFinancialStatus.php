<?php

namespace App\Enums;

/**
 * Financial status stored in a charge. "Overdue" is not stored: it is derived
 * from a pending charge past its due date (see ChargeStatus).
 */
enum ChargeFinancialStatus: string
{
    case Pending = 'pendente';
    case Paid = 'paga';
    case Canceled = 'cancelada';
}
