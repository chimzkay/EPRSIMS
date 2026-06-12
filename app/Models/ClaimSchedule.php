<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClaimSchedule extends Model
{
    protected $fillable = [
        'memo_id',
        'schedule_number',
        'activity_date',
        'purpose',
        'status',
        'created_by',
    ];

    protected $casts = [
        'activity_date' => 'date',
    ];

    public function memo()
    {
        return $this->belongsTo(Memo::class);
    }

    public function items()
    {
        return $this->hasMany(ClaimScheduleItem::class);
    }

    public function getTotalAmountAttribute(): float
    {
        return (float) $this->items->sum('total_amount');
    }
}
