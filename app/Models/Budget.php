<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Budget extends Model
{
    use HasFactory;

    protected $fillable = [
        'budget_line',
        'allocated_amount',
        'committed_amount',
        'spent_amount',
    ];

    public function getAvailableAmountAttribute()
    {
        return $this->allocated_amount
             - $this->committed_amount
             - $this->spent_amount;
    }
}
