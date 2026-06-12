<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClaimScheduleItem extends Model
{
    protected $fillable = [
        'claim_schedule_id',
        'beneficiary_id',
        'officer_source',
        'employee_id',
        'officer_name',
        'position',
        'department',
        'purpose',
        'from_district_id',
        'to_district_id',
        'other_from_district',
        'other_to_district',
        'claim_date',
        'days_hours',
        'primary_allowance_type',
        'primary_allowance_amount',
        'transport_amount',
        'other_allowance_type',
        'total_amount',
        'bank_id',
        'bank_branch_id',
        'bank_name',
        'bank_branch_name',
        'bank_account_number',
        'bank_sort_code',
        'signature_type',
        'signature_data',
        'signed_at',
    ];

    protected static function booted()
    {
        static::saving(function ($item) {
            $fuelTotal = $item->exists
                ? (float) $item->fuels()->sum('amount')
                : 0;

            $item->total_amount = self::calculateTotal([
                $item->allowance_amount,
                $item->transport_amount,
                $fuelTotal,
            ]);
        });
    }

    public function setDaysHoursAttribute($value): void
    {
        $this->attributes['days_hours'] =
            $value === null || $value === '' ? 0 : $value;
    }

    public function setTransportAmountAttribute($value): void
    {
        $this->attributes['transport_amount'] =
            $value === null || $value === '' ? 0 : $value;
    }

    protected $casts = [
        'claim_date' => 'date',
        'signed_at' => 'datetime',
    ];

    public function schedule()
    {
        return $this->belongsTo(ClaimSchedule::class, 'claim_schedule_id');
    }

    public function fuels()
    {
        return $this->hasMany(
            ClaimItemFuel::class,
            'claim_schedule_item_id'
        );
    }

    public function fromDistrict()
    {
        return $this->belongsTo(District::class, 'from_district_id');
    }

    public function toDistrict()
    {
        return $this->belongsTo(District::class, 'to_district_id');
    }

    public function getAllowanceAmountAttribute(): float
    {
        return round(
            (float) $this->primary_allowance_amount
            * (float) $this->days_hours,
            2
        );
    }

    public static function calculateTotal(array $amounts): float
    {
        return round((float) collect($amounts)->sum(), 2);
    }
}
