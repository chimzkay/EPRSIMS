<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChartOfAccount extends Model
{
    protected $fillable = [
        'financial_year_id',
        'head_code',
        'head_name',
        'department_code',
        'department_name',
        'programme_code',
        'programme_name',
        'sub_programme_code',
        'sub_programme_name',
        'commitment_item_code',
        'commitment_item_name',
        'account_code',
        'account_name',
        'is_active',
    ];

    public function financialYear()
    {
        return $this->belongsTo(FinancialYear::class);
    }
}
