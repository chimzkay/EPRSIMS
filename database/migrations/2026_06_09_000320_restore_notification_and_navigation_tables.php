<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->restoreSystemNotifications();
        $this->restoreActingAssignments();
        $this->restoreNavigationTables();
        $this->backfillPendingApprovalNotifications();
    }

    private function restoreSystemNotifications(): void
    {
        if (Schema::hasTable('system_notifications')) {
            return;
        }

        Schema::create('system_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('title');
            $table->text('message');
            $table->string('category')->default('System');
            $table->string('module_type')->nullable();
            $table->unsignedBigInteger('module_id')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
            $table->index(['module_type', 'module_id']);
        });
    }

    private function restoreActingAssignments(): void
    {
        if (Schema::hasTable('acting_assignments')) {
            return;
        }

        Schema::create('acting_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('role_name');
            $table->unsignedBigInteger('substantive_user_id')->nullable();
            $table->unsignedBigInteger('acting_user_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    private function restoreNavigationTables(): void
    {
        if (! Schema::hasTable('navigation_groups')) {
            Schema::create('navigation_groups', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('navigation_panels')) {
            Schema::create('navigation_panels', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('navigation_group_id')->nullable();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('route_name')->nullable();
                $table->string('description')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $pivotTables = [
            'navigation_panel_role' => [
                'navigation_panel_id',
                'role_id',
            ],
            'navigation_panel_user' => [
                'navigation_panel_id',
                'user_id',
            ],
            'navigation_group_role' => [
                'navigation_group_id',
                'role_id',
            ],
            'department_navigation_group' => [
                'navigation_group_id',
                'department_id',
            ],
        ];

        foreach ($pivotTables as $tableName => [$first, $second]) {
            if (Schema::hasTable($tableName)) {
                continue;
            }

            Schema::create($tableName, function (Blueprint $table) use (
                $first,
                $second
            ) {
                $table->unsignedBigInteger($first);
                $table->unsignedBigInteger($second);
                $table->primary([$first, $second]);
            });
        }
    }

    private function backfillPendingApprovalNotifications(): void
    {
        $pendingActions = DB::table('approval_actions')
            ->join('memos', 'memos.id', '=', 'approval_actions.module_id')
            ->where('approval_actions.module_type', 'memo')
            ->where('approval_actions.status', 'Pending')
            ->select([
                'approval_actions.assigned_to',
                'approval_actions.role_required',
                'memos.id as memo_id',
                'memos.memo_number',
                'memos.department_id',
            ])
            ->get();

        foreach ($pendingActions as $action) {
            $recipientId = $action->assigned_to
                ?: $this->roleRecipient(
                    $action->role_required,
                    $action->department_id
                );

            if (! $recipientId) {
                continue;
            }

            $exists = DB::table('system_notifications')
                ->where('user_id', $recipientId)
                ->where('module_type', 'memo')
                ->where('module_id', $action->memo_id)
                ->where('category', 'Approval')
                ->exists();

            if ($exists) {
                continue;
            }

            $isAudit = $action->role_required === 'Internal Auditor';

            DB::table('system_notifications')->insert([
                'user_id' => $recipientId,
                'title' => $isAudit
                    ? 'Pre-Audit Required'
                    : 'New Memo Approval',
                'message' => 'Memo ' . $action->memo_number
                    . ($isAudit
                        ? ' requires Internal Audit pre-audit.'
                        : ' requires your approval.'),
                'category' => 'Approval',
                'module_type' => 'memo',
                'module_id' => $action->memo_id,
                'is_read' => false,
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function roleRecipient(
        string $roleName,
        ?int $departmentId
    ): ?int {
        $query = DB::table('users')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->where('roles.name', $roleName)
            ->where('users.is_approved', true);

        if ($roleName === 'HOD' && $departmentId) {
            $query->where('users.department_id', $departmentId);
        }

        return $query->value('users.id');
    }

    public function down(): void
    {
        // Runtime repair tables and regenerated notifications are retained.
    }
};
