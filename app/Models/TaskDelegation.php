<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskDelegation extends Model
{
    protected $fillable = [
        'approval_action_id',
        'delegated_by',
        'delegated_to',
        'reason',
        'status',
        'submission_comment',
        'submitted_at',
        'revoked_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', 'Active');
    }

    public function approvalAction()
    {
        return $this->belongsTo(ApprovalAction::class);
    }

    public function delegatedBy()
    {
        return $this->belongsTo(User::class, 'delegated_by');
    }

    public function delegatedTo()
    {
        return $this->belongsTo(User::class, 'delegated_to');
    }
}
