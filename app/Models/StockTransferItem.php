<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransferItem extends Model
{
    protected $fillable = [
        'stock_transfer_id',
        'product_id',
        'qty_requested',
        'qty_dispatched',
        'qty_received',
        'qty_discrepancy',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_transfer_id' => 'integer',
            'product_id' => 'integer',
            'qty_requested' => 'integer',
            'qty_dispatched' => 'integer',
            'qty_received' => 'integer',
            'qty_discrepancy' => 'integer',
        ];
    }

    public function stockTransfer(): BelongsTo
    {
        return $this->belongsTo(StockTransfer::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
