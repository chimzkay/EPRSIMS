<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GrnItem extends Model
{
    protected $fillable = [
        'grn_id',
        'inventory_item_id',
        'description',
        'order_voucher_no',
        'unit',
        'quantity',
        'unit_price',
        'total_value',
        'serial_number',
        'asset_tag_number',
        'condition',
    ];

    public function grn()
    {
        return $this->belongsTo(GrnNote::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
