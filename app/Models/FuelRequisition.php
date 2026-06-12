<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelRequisition extends Model
{
    protected $fillable = [
        'memo_id',
        'fuel_req_number',
        'department_id',
        'driver_name',
        'vehicle_registration',
        'source_location',
        'purpose',
        'request_date',
        'status',
    ];

    protected $casts = [
        'request_date' => 'date',
    ];

    public function memo()
    {
        return $this->belongsTo(Memo::class);
    }

    public function items()
    {
        return $this->hasMany(FuelRequisitionItem::class);
    }
}
