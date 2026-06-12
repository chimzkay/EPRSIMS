<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Department extends Model
{
    protected $fillable = [

        'name',

        'category',

        'code',

        'is_active',

    ];

    public function navigationGroups()
    {
        return $this->belongsToMany(
            NavigationGroup::class,
            'department_navigation_group'
        );
    }
}
