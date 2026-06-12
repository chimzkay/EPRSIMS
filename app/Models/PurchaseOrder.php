<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'po_number',
        'pr_id',
        'prepared_by',
        'supplier_id',
        'supplier_name',
        'po_amount',
        'preparation_notes',
        'status',
        'stores_status',
        'stores_processing_type',
        'issued_at',
        'forwarded_to_stores_at',
        'stores_completed_at',
    ];

    protected $casts = [
        'issued_at' => 'datetime',
        'forwarded_to_stores_at' => 'datetime',
        'stores_completed_at' => 'datetime',
    ];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function purchaseRequisition()
    {
        return $this->belongsTo(PurchaseRequisition::class, 'pr_id');
    }

    public function preparedBy()
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function grnNotes()
    {
        return $this->hasMany(GrnNote::class, 'po_id');
    }

    public function storeIssues()
    {
        return $this->hasMany(StoreIssue::class, 'po_id');
    }

    public function assets()
    {
        return $this->hasMany(AssetRegister::class, 'po_id');
    }

    public function fuelLedgers()
    {
        return $this->hasMany(FuelLedger::class, 'po_id');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'module_id')
            ->where('module_type', 'purchase_order');
    }

    public function payeeName(): string
    {
        return $this->supplier?->supplier_name
            ?? $this->supplier_name
            ?? 'N/A';
    }
}
