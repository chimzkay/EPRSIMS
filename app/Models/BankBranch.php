<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankBranch extends Model
{
    protected $fillable = [
        'bank_id',
        'name',
        'sort_code',
        'is_other',
        'is_verified',
        'source_url',
        'is_active',
    ];

    protected $casts = [
        'is_other' => 'boolean',
        'is_verified' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function bank()
    {
        return $this->belongsTo(Bank::class);
    }
}
