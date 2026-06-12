<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roles = [
            'Requesting Officer',
            'HOD',
            'Director Finance',
            'Council Secretary',
            'Chief Procurement Officer',
            'Internal Auditor',
            'Council Secretary',
            'Accounts Officer',
        ];

        $memoIds = DB::table('purchase_requisitions')
            ->whereNotNull('memo_id')
            ->pluck('memo_id')
            ->unique();

        foreach ($memoIds as $memoId) {
            $actions = DB::table('approval_actions')
                ->where('module_type', 'memo')
                ->where('module_id', $memoId)
                ->orderBy('step_order')
                ->get();

            if ($actions->isEmpty()) {
                continue;
            }

            $buckets = $actions->groupBy('role_required')
                ->map(fn ($items) => $items->values());
            $used = [];
            $ordered = collect();

            foreach ($roles as $role) {
                $index = $used[$role] ?? 0;
                $action = $buckets->get($role)?->get($index);

                if ($action) {
                    $ordered->push($action);
                    $used[$role] = $index + 1;
                }
            }

            if ($ordered->count() !== count($roles)) {
                continue;
            }

            DB::table('approval_actions')
                ->whereIn('id', $ordered->pluck('id'))
                ->increment('step_order', 100);

            $nextPendingId = $ordered->first(
                fn ($action) => ! in_array(
                    $action->status,
                    ['Approved', 'Completed'],
                    true
                )
            )?->id;

            foreach ($ordered as $step => $action) {
                $completed = in_array(
                    $action->status,
                    ['Approved', 'Completed'],
                    true
                );

                DB::table('approval_actions')
                    ->where('id', $action->id)
                    ->update([
                        'step_order' => $step,
                        'status' => $completed
                            ? $action->status
                            : ($action->id === $nextPendingId
                                ? 'Pending'
                                : 'Waiting'),
                        'updated_at' => now(),
                    ]);
            }

            $nextAction = $ordered->firstWhere('id', $nextPendingId);
            if ($nextAction) {
                DB::table('memos')
                    ->where('id', $memoId)
                    ->update([
                        'status' => 'Pending ' . $nextAction->role_required,
                        'updated_at' => now(),
                    ]);
            }
        }
    }

    public function down(): void
    {
        // Historical approvals are intentionally not reordered backwards.
    }
};
