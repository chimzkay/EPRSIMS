<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GrnNote extends Model
{
    protected $fillable = [
        'po_id',
        'grn_number',
        'received_by',
        'received_date',
        'remarks',
        'status',
    ];

    protected $casts = [
        'received_date' => 'date',
    ];

    public function items()
    {
        return $this->hasMany(GrnItem::class, 'grn_id');
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'module_id')
            ->where('module_type', 'grn');
    }

    public function storeIssues()
    {
        return $this->hasMany(StoreIssue::class, 'grn_id');
    }
}
