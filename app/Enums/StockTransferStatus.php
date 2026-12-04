<?php

namespace App\Enums;

enum StockTransferStatus: string
{
    case REQUESTED = 'requested';
    case IN_TRANSIT = 'in_transit';
    case RECEIVED = 'received';
}
