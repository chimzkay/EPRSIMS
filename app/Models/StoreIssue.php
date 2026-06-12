<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreIssue extends Model
{
    protected $fillable = [
        'po_id',
        'grn_id',
        'issue_number',
        'department_id',
        'issued_to_employee_id',
        'recipient_name',
        'issued_by_user_id',
        'date_issued',
        'reference',
        'remarks',
        'signature_type',
        'signature_data',
        'signed_at',
    ];

    protected $casts = [
        'date_issued' => 'date',
        'signed_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(StoreIssueItem::class, 'issue_id');
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function grn()
    {
        return $this->belongsTo(GrnNote::class, 'grn_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function recipient()
    {
        return $this->belongsTo(Employee::class, 'issued_to_employee_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by_user_id');
    }
}
