<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NavigationPanel extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'route_name',
        'description',
        'navigation_group_id',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'navigation_panel_role');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'navigation_panel_user');
    }

    public function group()
    {
        return $this->belongsTo(
            NavigationGroup::class,
            'navigation_group_id'
        );
    }
}
