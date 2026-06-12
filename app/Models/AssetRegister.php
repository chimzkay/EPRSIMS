<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssetRegister extends Model
{
    protected $table = 'asset_register';

    protected $fillable = [
        'po_id',
        'inventory_item_id',
        'asset_name',
        'asset_category',
        'asset_tag_number',
        'serial_number',
        'assigned_to_employee_id',
        'assigned_date',
        'acquired_date',
        'status',
        'created_by',
        'disposal_remarks',
        'disposed_at',
        'disposed_by',
    ];

    protected $casts = [
        'assigned_date' => 'date',
        'acquired_date' => 'date',
        'disposed_at' => 'datetime',
    ];

    public function inventoryItem()
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function custodian()
    {
        return $this->belongsTo(Employee::class, 'assigned_to_employee_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function disposer()
    {
        return $this->belongsTo(User::class, 'disposed_by');
    }
}
