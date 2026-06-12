<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bank extends Model
{
    protected $fillable = [
        'name',
        'short_name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function branches()
    {
        return $this->hasMany(BankBranch::class);
    }

    public function councilAccounts()
    {
        return $this->hasMany(CouncilBankAccount::class);
    }
}
