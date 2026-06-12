<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemNotification extends Model
{
    public const CATEGORY_APPROVAL = 'Approval';
    public const CATEGORY_RETURN = 'Return';
    public const CATEGORY_RESUBMISSION = 'Resubmission';
    public const CATEGORY_SYSTEM = 'System';

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'category',
        'module_type',
        'module_id',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function markAsRead(): void
    {
        if ($this->is_read) {
            return;
        }

        $this->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }

    public function destinationUrl(): ?string
    {
        if (! $this->module_id) {
            return null;
        }

        return match ($this->module_type) {
            'memo' => route('memos.show', $this->module_id),
            default => null,
        };
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
