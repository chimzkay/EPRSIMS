<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreIssueItem extends Model
{
    protected $fillable = [
        'issue_id',
        'inventory_item_id',
        'serial_number',
        'asset_tag_number',
        'quantity_issued',
    ];

    public function issue()
    {
        return $this->belongsTo(StoreIssue::class);
    }

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
