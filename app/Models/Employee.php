<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    protected $fillable = [
        'employee_number',
        'department_id',
        'division_id',
        'first_name',
        'last_name',
        'date_of_birth',
        'date_of_engagement',
        'nrc_number',
        'social_security_number',
        'leave_balance',
        'gender',
        'basic_rate',
        'payroll_type',
        'payment_method',
        'grade',
        'position',
        'employee_type',
        'source_department_code',
        'source_division_code',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'date_of_engagement' => 'date',
        'leave_balance' => 'decimal:2',
        'basic_rate' => 'decimal:2',
    ];

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function memos()
    {
        return $this->hasMany(Memo::class, 'requesting_officer_id');
    }

    public function purchaseRequisitions()
    {
        return $this->hasMany(PurchaseRequisition::class, 'requesting_officer_id');
    }
}
