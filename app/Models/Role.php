<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function navigationPanels()
    {
        return $this->belongsToMany(
            NavigationPanel::class,
            'navigation_panel_role'
        );
    }

    public function navigationGroups()
    {
        return $this->belongsToMany(
            NavigationGroup::class,
            'navigation_group_role'
        );
    }
}
