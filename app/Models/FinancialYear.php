<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FinancialYear extends Model
{
    protected $fillable = [
        'year_name',
        'start_date',
        'end_date',
        'is_active',
        'status',
    ];

    public static function getActiveYear()
    {
        return self::where('is_active', true)->first();
    }
}
