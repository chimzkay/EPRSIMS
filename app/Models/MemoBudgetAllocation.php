<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemoBudgetAllocation extends Model
{
    protected $fillable = [
        'memo_id',
        'budget_allocation_id',
        'requested_amount',
        'purpose',
    ];

    protected $casts = [
        'requested_amount' => 'decimal:2',
    ];

    public function budgetAllocation()
    {
        return $this->belongsTo(BudgetAllocation::class);
    }
}
