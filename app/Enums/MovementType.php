<?php

namespace App\Enums;

enum MovementType: string
{
    case PURCHASE_IN = 'purchase_in';
    case SALE_OUT = 'sale_out';
    case SALE_RETURN = 'sale_return';
    case ADJUSTMENT = 'adjustment';
    case TRANSFER_OUT = 'transfer_out';
    case TRANSFER_IN = 'transfer_in';
    case TRANSFER_DISCREPANCY = 'transfer_discrepancy';
}
