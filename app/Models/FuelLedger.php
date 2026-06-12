<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuelLedger extends Model
{
    protected $fillable = [
        'po_id',
        'vehicle_id',
        'drawer_employee_id',
        'ledger_number',
        'issue_date',
        'activity',
        'vehicle_registration',
        'vehicle_details',
        'quantity',
        'unit',
        'fuel_type',
        'drawer_name',
        'signature_type',
        'signature_data',
        'signed_at',
        'issued_by',
        'remarks',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'quantity' => 'decimal:2',
        'signed_at' => 'datetime',
    ];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class, 'po_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function drawerEmployee()
    {
        return $this->belongsTo(Employee::class, 'drawer_employee_id');
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
