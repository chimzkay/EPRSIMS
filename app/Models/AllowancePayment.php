<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AllowancePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'memo_id',
        'beneficiary_id',
        'allowance_type',
        'council_type',
        'division_id',
        'fuel_movement_type',
        'uses_grz_vehicle',
        'distance_km',
        'pump_price',
        'fuel_litres',
        'retirement_required',
        'retired_at',
        'rate',
        'days',
        'total_amount',
        'status',
        'hod_approved',
        'finance_confirmed',
        'audit_cleared',
        'submitted_at',
        'hod_approved_at',
        'finance_confirmed_at',
        'audit_cleared_at',
        'paid_at',
    ];

    protected $casts = [
        'uses_grz_vehicle' => 'boolean',
        'retirement_required' => 'boolean',
        'retired_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($allowance) {

            $beneficiary = \App\Models\Beneficiary::find($allowance->beneficiary_id);

            if (! $beneficiary) {
                throw new \Exception('Beneficiary not found.');
            }

            if ($allowance->allowance_type === 'fuel_out_of_district') {
                if ($allowance->uses_grz_vehicle) {
                    $allowance->total_amount = self::outOfDistrictFuelAmount(
                        $allowance->distance_km,
                        $allowance->pump_price
                    );
                    $allowance->retirement_required = false;
                } else {
                    $allowance->retirement_required = true;
                }
            } elseif ($allowance->allowance_type === 'fuel_local_movement') {
                $allowance->total_amount = self::localFuelAmount(
                    $allowance->fuel_litres,
                    $allowance->pump_price
                );
                $allowance->retirement_required = false;
            } else {
                $rateRecord = \App\Models\AllowanceRate::where(
                    'category_id',
                    $beneficiary->category_id
                )
                    ->where('allowance_type', $allowance->allowance_type)
                    ->whereIn('council_type', [
                        $allowance->council_type,
                        str_replace(' Council', '', $allowance->council_type),
                    ])
                    ->when(
                        $allowance->division_id,
                        fn ($query) => $query->where(
                            'division_id',
                            $allowance->division_id
                        )
                    )
                    ->first();

                if ($rateRecord) {
                    $allowance->rate = $rateRecord->daily_rate;
                    $allowance->total_amount = $allowance->rate * $allowance->days;
                } elseif (! $allowance->total_amount) {
                    throw new \Exception(
                        'Allowance rate is not configured. Enter an estimated amount for this draft.'
                    );
                }
            }

            $allowance->status = 'draft';

        });
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function requiresRetirement(): bool
    {
        return $this->retirement_required && ! $this->retired_at;
    }

    public static function outOfDistrictFuelAmount(
        float $distanceKm,
        float $pumpPrice
    ): float {
        return round(($distanceKm * 1.1 * $pumpPrice * 2) / 2, 2);
    }

    public static function localFuelAmount(
        float $litres,
        float $pumpPrice
    ): float {
        return round($litres * $pumpPrice, 2);
    }

    public function submit()
    {
        $this->status = 'submitted';
        $this->submitted_at = now();
        $this->save();
    }

    public function approveByHod()
    {
        $this->hod_approved = true;
        $this->status = 'hod_approved';
        $this->hod_approved_at = now();
        $this->save();
    }

    public function confirmByFinance()
    {
        if (! $this->hod_approved) {
            throw new \Exception('Cannot confirm before HoD approval.');
        }

        $memo = \App\Models\Memo::find($this->memo_id);

        if (! $memo) {
            throw new \Exception('Memo not found.');
        }

        $budget = \App\Models\Budget::where('budget_line', $memo->budget_line)->first();

        if (! $budget) {
            throw new \Exception('Budget line not configured.');
        }

        if ($budget->available_amount < $this->total_amount) {
            throw new \Exception('Insufficient budget available.');
        }

        $budget->committed_amount += $this->total_amount;
        $budget->save();

        $this->finance_confirmed = true;
        $this->status = 'finance_confirmed';
        $this->finance_confirmed_at = now();
        $this->save();
    }

    public function clearByAudit()
    {
        if (! $this->finance_confirmed) {
            throw new \Exception('Cannot clear audit before finance confirmation.');
        }

        $this->audit_cleared = true;
        $this->status = 'ready_for_payment';
        $this->audit_cleared_at = now();
        $this->save();
    }

    public function markAsPaid()
    {
        if (! $this->audit_cleared) {
            throw new \Exception('Cannot pay before audit clearance.');
        }

        $memo = \App\Models\Memo::find($this->memo_id);
        $budget = \App\Models\Budget::where('budget_line', $memo->budget_line)->first();

        $budget->committed_amount -= $this->total_amount;
        $budget->spent_amount += $this->total_amount;
        $budget->save();

        $this->status = 'paid';
        $this->paid_at = now();
        $this->save();
    }
}
