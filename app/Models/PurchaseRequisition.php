<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseRequisition extends Model
{
    protected $fillable = [
        'pr_number',
        'memo_id',
        'department_id',
        'requesting_officer_id',
        'procurement_type',
        'procurement_category',
        'procurement_method',
        'egp_required',
        'egp_status',
        'procurement_decision_notes',
        'classified_by',
        'classified_at',
        'justification',
        'budget_line',
        'total_estimated_amount',
        'status',
    ];

    protected $casts = [
        'egp_required' => 'boolean',
        'classified_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function memo()
    {
        return $this->belongsTo(Memo::class);
    }

    public function requestingOfficer()
    {
        return $this->belongsTo(Employee::class, 'requesting_officer_id');
    }

    public function purchaseOrders()
    {
        return $this->hasMany(PurchaseOrder::class, 'pr_id');
    }

    public function latestPurchaseOrder()
    {
        return $this->hasOne(PurchaseOrder::class, 'pr_id')->latestOfMany();
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'module_id')
            ->where('module_type', 'purchase_requisition');
    }

    public function isPaid(): bool
    {
        $paidStatuses = ['Paid', 'Payment Complete', 'Completed'];

        return in_array($this->status, $paidStatuses, true)
            || $this->purchaseOrders->contains(
                fn ($order) => in_array($order->status, $paidStatuses, true)
            );
    }

    public function items()
    {
        return $this->hasMany(PurchaseRequisitionItem::class, 'pr_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'requesting_officer_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function classifier()
    {
        return $this->belongsTo(User::class, 'classified_by');
    }
}
