<?php

namespace App\Enums;

/**
 * Status of one send attempt of a charge (RN04).
 */
enum ChargeDispatchStatus: string
{
    case Sent = 'enviada';
    case Delivered = 'entregue';
    case Read = 'lida';
    case Failed = 'falhou';
}
