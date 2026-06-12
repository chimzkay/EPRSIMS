<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'inventory_item_id',
        'movement_date',
        'movement_type',
        'reference_type',
        'reference_id',
        'qty_in',
        'qty_out',
        'unit_cost',
        'remarks',
    ];

    protected $casts = [
        'movement_date' => 'date',
        'qty_in' => 'decimal:2',
        'qty_out' => 'decimal:2',
        'unit_cost' => 'decimal:2',
    ];

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
