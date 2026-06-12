<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class District extends Model
{
    protected $fillable = [
        'name',
        'province',
        'latitude',
        'longitude',
        'coordinates_verified_at',
        'council_name',
        'council_type',
        'is_other',
        'is_active',
    ];

    protected $casts = [
        'is_other' => 'boolean',
        'is_active' => 'boolean',
        'coordinates_verified_at' => 'datetime',
    ];
}
