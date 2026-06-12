<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NavigationGroup extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function panels()
    {
        return $this->hasMany(NavigationPanel::class)
            ->orderBy('sort_order');
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'navigation_group_role');
    }

    public function departments()
    {
        return $this->belongsToMany(
            Department::class,
            'department_navigation_group'
        );
    }
}
