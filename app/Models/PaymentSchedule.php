<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSchedule extends Model
{
    protected $fillable = [
        'schedule_number',
        'memo_id',
        'payment_type',
        'input_method',
        'total_amount',
        'status',
        'notes',
    ];

    public function memo()
    {
        return $this->belongsTo(Memo::class);
    }
}
