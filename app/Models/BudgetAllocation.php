<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BudgetAllocation extends Model
{
    protected $fillable = [
        'department_name',
        'programme_name',
        'sub_programme_name',
        'item_description',
        'allocated_amount',
        'committed_amount',
        'spent_amount',
        'financial_year',
        'is_active',
    ];

    protected $casts = [
        'allocated_amount' => 'decimal:2',
        'committed_amount' => 'decimal:2',
        'spent_amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function getAvailableAmountAttribute(): float
    {
        return (float) $this->allocated_amount
            - (float) $this->committed_amount
            - (float) $this->spent_amount;
    }
}
