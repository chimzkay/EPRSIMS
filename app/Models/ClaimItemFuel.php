<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClaimItemFuel extends Model
{
    protected $fillable = [
        'claim_schedule_item_id',
        'vehicle_id',
        'vehicle_registration',
        'distance_km',
        'distance_source',
        'pump_price',
        'amount',
    ];

    public function item()
    {
        return $this->belongsTo(
            ClaimScheduleItem::class,
            'claim_schedule_item_id'
        );
    }
}
