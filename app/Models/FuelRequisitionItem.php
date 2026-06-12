<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelRequisitionItem extends Model
{
    protected $fillable = [
        'fuel_requisition_id',
        'fuel_type',
        'liters',
        'unit_price',
        'total_cost',
    ];

    protected $casts = [
        'liters' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    public function fuelRequisition()
    {
        return $this->belongsTo(FuelRequisition::class);
    }
}
