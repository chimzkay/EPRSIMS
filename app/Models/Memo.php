<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Memo extends Model
{
    protected $fillable = [
        'memo_number',
        'department_id',
        'requesting_officer_id',
        'path_type',
        'memo_type',
        'subject',
        'estimated_amount',
        'status',
        'description',
        'budget_line',
        'selected_council_bank_account_id',
        'funds_status',
        'finance_comment',
    ];

    public function purchaseRequisitions()
    {
        return $this->hasMany(PurchaseRequisition::class);
    }

    public function paymentSchedule()
    {
        return $this->hasOne(PaymentSchedule::class);
    }

    public function allowancePayments()
    {
        return $this->hasMany(AllowancePayment::class);
    }

    public function claimSchedule()
    {
        return $this->hasOne(ClaimSchedule::class);
    }

    public function fuelRequisition()
    {
        return $this->hasOne(FuelRequisition::class);
    }

    public function requestingOfficer()
    {
        return $this->belongsTo(User::class, 'requesting_officer_id');
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function approvalActions()
    {
        return $this->hasMany(ApprovalAction::class, 'module_id')
            ->where('module_type', 'memo')
            ->orderBy('step_order');
    }

    public function currentPendingApproval()
    {
        return $this->hasOne(ApprovalAction::class, 'module_id')
            ->where('module_type', 'memo')
            ->where('status', 'Pending')
            ->orderBy('step_order');
    }

    public function attachments()
    {
        return $this->hasMany(Attachment::class, 'module_id')
            ->where('module_type', 'memo');
    }

    public function budgetAllocations()
    {
        return $this->hasMany(MemoBudgetAllocation::class);
    }

    public function selectedCouncilBankAccount()
    {
        return $this->belongsTo(
            CouncilBankAccount::class,
            'selected_council_bank_account_id'
        );
    }

    public function canBeDeletedBy(User $user): bool
    {
        if ($this->requesting_officer_id !== $user->id) {
            return false;
        }

        if ($this->relationLoaded('approvalActions')) {
            return ! $this->approvalActions->contains(
                fn (ApprovalAction $action) =>
                    $action->decision === 'Approved'
            );
        }

        return ! $this->approvalActions()
            ->where('decision', 'Approved')
            ->exists();
    }
}
