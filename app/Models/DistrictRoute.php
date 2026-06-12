<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DistrictRoute extends Model
{
    protected $fillable = [
        'from_district_id',
        'to_district_id',
        'distance_km',
        'provider',
        'verified_at',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];
}
