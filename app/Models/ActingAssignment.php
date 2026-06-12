<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class ActingAssignment extends Model
{
    protected $fillable = [
        'role_name',
        'substantive_user_id',
        'acting_user_id',
        'start_date',
        'end_date',
        'reason',
        'is_active',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'is_active' => 'boolean',
    ];

    public function scopeActiveNow(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereDate('start_date', '<=', today())
            ->whereDate('end_date', '>=', today());
    }

    public function substantiveUser()
    {
        return $this->belongsTo(User::class, 'substantive_user_id');
    }

    public function actingUser()
    {
        return $this->belongsTo(User::class, 'acting_user_id');
    }
}
