<?php

namespace App\Models;

use App\Enums\MovementType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

class StockMovement extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'product_id',
        'inventory_id',
        'branch_id',
        'qty_delta',
        'movement_type',
        'notes',
        'reference_id',
        'reference_type',
        'balance_after',
        'created_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'product_id' => 'integer',
            'inventory_id' => 'integer',
            'branch_id' => 'integer',
            'qty_delta' => 'integer',
            'movement_type' => MovementType::class,
            'reference_id' => 'integer',
            'balance_after' => 'integer',
            'created_by' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Stock movements are immutable and cannot be updated.');
        });

        static::deleting(function (): void {
            throw new LogicException('Stock movements are immutable and cannot be deleted.');
        });
    }
}
