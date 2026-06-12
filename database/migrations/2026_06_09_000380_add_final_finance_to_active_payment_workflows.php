<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $procurementRoles = [
            'Requesting Officer',
            'HOD',
            'Director Finance',
            'Council Secretary',
            'Chief Procurement Officer',
            'Internal Auditor',
            'Council Secretary',
            'Director Finance',
            'Accounts Officer',
            'Director Finance',
        ];

        $procurementMemoIds = DB::table('purchase_requisitions')
            ->whereNotNull('memo_id')
            ->pluck('memo_id')
            ->unique();

        foreach ($procurementMemoIds as $memoId) {
            $this->syncRoles($memoId, $procurementRoles);
        }

        $paymentMemoIds = DB::table('approval_actions')
            ->where('module_type', 'memo')
            ->where('role_required', 'Accounts Officer')
            ->whereNotIn('module_id', $procurementMemoIds)
            ->pluck('module_id')
            ->unique();

        foreach ($paymentMemoIds as $memoId) {
            $financeCount = DB::table('approval_actions')
                ->where('module_type', 'memo')
                ->where('module_id', $memoId)
                ->where('role_required', 'Director Finance')
                ->count();

            if ($financeCount >= 2) {
                continue;
            }

            $maxStep = (int) DB::table('approval_actions')
                ->where('module_type', 'memo')
                ->where('module_id', $memoId)
                ->max('step_order');

            DB::table('approval_actions')->insert([
                'module_type' => 'memo',
                'module_id' => $memoId,
                'step_order' => $maxStep + 1,
                'role_required' => 'Director Finance',
                'status' => 'Waiting',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function syncRoles(int $memoId, array $roles): void
    {
        $existing = DB::table('approval_actions')
            ->where('module_type', 'memo')
            ->where('module_id', $memoId)
            ->orderBy('step_order')
            ->get();

        $buckets = $existing->groupBy('role_required')
            ->map(fn ($items) => $items->values());
        $used = [];
        $ordered = collect();

        foreach ($roles as $role) {
            $index = $used[$role] ?? 0;
            $action = $buckets->get($role)?->get($index);

            if (! $action) {
                $id = DB::table('approval_actions')->insertGetId([
                    'module_type' => 'memo',
                    'module_id' => $memoId,
                    'step_order' => 1000 + $ordered->count(),
                    'role_required' => $role,
                    'status' => 'Waiting',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $action = DB::table('approval_actions')->find($id);
            }

            $ordered->push($action);
            $used[$role] = $index + 1;
        }

        DB::table('approval_actions')
            ->whereIn('id', $ordered->pluck('id'))
            ->increment('step_order', 100);

        $pendingSeen = false;
        foreach ($ordered as $step => $action) {
            $completed = in_array(
                $action->status,
                ['Approved', 'Completed'],
                true
            );
            $status = $action->status;

            if (! $completed) {
                $status = $pendingSeen ? 'Waiting' : 'Pending';
                $pendingSeen = true;
            }

            DB::table('approval_actions')
                ->where('id', $action->id)
                ->update([
                    'step_order' => $step,
                    'status' => $status,
                    'updated_at' => now(),
                ]);
        }

        $pending = DB::table('approval_actions')
            ->whereIn('id', $ordered->pluck('id'))
            ->where('status', 'Pending')
            ->first();

        if ($pending) {
            DB::table('memos')->where('id', $memoId)->update([
                'status' => 'Pending ' . $pending->role_required,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Historical workflow stages are not deleted on rollback.
    }
};
