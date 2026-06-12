<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalaryStructure extends Model
{
    protected $fillable = [
        'name',
        'description',
        'is_active',
    ];

    public function grades()
    {
        return $this->hasMany(Grade::class);
    }
}
