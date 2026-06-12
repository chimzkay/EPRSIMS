<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'supplier_name',
        'tpin',
        'pacra_number',
        'zppa_registration_number',
        'supplier_category_id',
        'subcategory',
        'phone',
        'email',
        'address',
        'contact_person',
        'physical_address',
        'status',
        'expiry_date',
        'bank_id',
        'bank_branch_id',
        'bank_name',
        'bank_branch_name',
        'bank_account_name',
        'bank_account_number',
        'bank_sort_code',
        'is_active',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    public function category()
    {
        return $this->belongsTo(
            SupplierCategory::class,
            'supplier_category_id'
        );
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }

    public function bankBranch()
    {
        return $this->belongsTo(BankBranch::class);
    }

    public function complianceDocuments()
    {
        return $this->hasMany(Attachment::class, 'module_id')
            ->where('module_type', 'supplier');
    }
}
