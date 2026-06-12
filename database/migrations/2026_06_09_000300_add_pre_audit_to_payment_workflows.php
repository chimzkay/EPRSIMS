<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $paymentTypes = config(
            'ewams.modules.administrative_payments.memo_types',
            []
        );

        DB::table('memos')
            ->whereIn('memo_type', $paymentTypes)
            ->orderBy('id')
            ->chunkById(100, function ($memos) {
                foreach ($memos as $memo) {
                    $hasAudit = DB::table('approval_actions')
                        ->where('module_type', 'memo')
                        ->where('module_id', $memo->id)
                        ->where('role_required', 'Internal Auditor')
                        ->exists();

                    if ($hasAudit) {
                        continue;
                    }

                    $finance = DB::table('approval_actions')
                        ->where('module_type', 'memo')
                        ->where('module_id', $memo->id)
                        ->where('role_required', 'Director Finance')
                        ->whereIn('status', ['Pending', 'Waiting'])
                        ->orderBy('step_order')
                        ->first();

                    if (! $finance) {
                        continue;
                    }

                    DB::transaction(function () use ($memo, $finance) {
                        $actions = DB::table('approval_actions')
                            ->where('module_type', 'memo')
                            ->where('module_id', $memo->id)
                            ->where('step_order', '>=', $finance->step_order)
                            ->orderByDesc('step_order')
                            ->get();

                        foreach ($actions as $action) {
                            DB::table('approval_actions')
                                ->where('id', $action->id)
                                ->update([
                                    'step_order' => $action->step_order + 1,
                                ]);
                        }

                        $auditStatus = $finance->status === 'Pending'
                            ? 'Pending'
                            : 'Waiting';

                        DB::table('approval_actions')->insert([
                            'module_type' => 'memo',
                            'module_id' => $memo->id,
                            'step_order' => $finance->step_order,
                            'role_required' => 'Internal Auditor',
                            'assigned_to' => null,
                            'user_id' => null,
                            'decision' => null,
                            'status' => $auditStatus,
                            'comment' => null,
                            'action_time' => null,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);

                        if ($finance->status === 'Pending') {
                            DB::table('task_delegations')
                                ->where(
                                    'approval_action_id',
                                    $finance->id
                                )
                                ->whereIn('status', ['Active', 'Submitted'])
                                ->update([
                                    'status' => 'Revoked',
                                    'revoked_at' => now(),
                                    'updated_at' => now(),
                                ]);

                            DB::table('approval_actions')
                                ->where('id', $finance->id)
                                ->update([
                                    'status' => 'Waiting',
                                    'assigned_to' => null,
                                ]);

                            DB::table('memos')
                                ->where('id', $memo->id)
                                ->update([
                                    'status' => 'Pending Internal Auditor',
                                    'updated_at' => now(),
                                ]);
                        }
                    });
                }
            });
    }

    public function down(): void
    {
        // Pre-audit records are part of the permanent approval trail.
    }
};
