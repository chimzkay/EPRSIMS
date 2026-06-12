<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $auditorId = DB::table('users')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->where('roles.name', 'Internal Auditor')
            ->where('users.is_approved', true)
            ->value('users.id');

        if (! $auditorId) {
            return;
        }

        $pendingAudits = DB::table('approval_actions')
            ->join('memos', 'memos.id', '=', 'approval_actions.module_id')
            ->where('approval_actions.module_type', 'memo')
            ->where('approval_actions.role_required', 'Internal Auditor')
            ->where('approval_actions.status', 'Pending')
            ->select([
                'memos.id as memo_id',
                'memos.memo_number',
            ])
            ->get();

        foreach ($pendingAudits as $audit) {
            $exists = DB::table('system_notifications')
                ->where('user_id', $auditorId)
                ->where('module_type', 'memo')
                ->where('module_id', $audit->memo_id)
                ->where('category', 'Approval')
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('system_notifications')->insert([
                'user_id' => $auditorId,
                'title' => 'Pre-Audit Required',
                'message' => 'Memo ' . $audit->memo_number
                    . ' requires Internal Audit pre-audit.',
                'category' => 'Approval',
                'module_type' => 'memo',
                'module_id' => $audit->memo_id,
                'is_read' => false,
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Notification history is intentionally retained.
    }
};
