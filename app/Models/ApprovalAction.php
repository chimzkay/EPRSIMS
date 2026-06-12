<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApprovalAction extends Model
{
    protected $fillable = [
        'module_type',
        'module_id',
        'step_order',
        'role_required',
        'assigned_to',
        'user_id',
        'decision',
        'status',
        'comment',
        'signature_type',
        'signature_data',
        'action_time',
        'stamp_applied_at',
    ];

    protected $casts = [
        'action_time' => 'datetime',
        'stamp_applied_at' => 'datetime',
    ];

    public function assignedUser()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function actionUser()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function taskDelegations()
    {
        return $this->hasMany(TaskDelegation::class);
    }

    public function activeTaskDelegation()
    {
        return $this->hasOne(TaskDelegation::class)
            ->where('status', 'Active')
            ->latestOfMany();
    }

    public function memo()
    {
    return $this->belongsTo(Memo::class, 'module_id');

    }
}
