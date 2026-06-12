<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AllowanceRate extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'division_id',
        'allowance_type',
        'daily_rate',
        'council_type',
    ];

    public function division()
    {
        return $this->belongsTo(Division::class);
    }
}
