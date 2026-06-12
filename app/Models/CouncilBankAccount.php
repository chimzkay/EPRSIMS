<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CouncilBankAccount extends Model
{
    protected $fillable = [
        'bank_id',
        'account_name',
        'account_number',
        'currency_code',
        'opening_balance',
        'opening_balance_as_of',
        'is_active',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'opening_balance_as_of' => 'date',
        'is_active' => 'boolean',
    ];

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }
}
