<?php

namespace Tests\Feature;

use App\Models\ActingAssignment;
use App\Models\ApprovalAction;
use App\Models\Memo;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoleAndDelegationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_approved')->default(true);
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->boolean('panels_customized')->default(false);
            $table->string('government_grade')->nullable();
            $table->integer('erp_level')->default(1);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('acting_assignments', function (Blueprint $table) {
            $table->id();
            $table->string('role_name');
            $table->foreignId('substantive_user_id')->nullable();
            $table->foreignId('acting_user_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->text('reason')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('navigation_panels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('navigation_panel_role', function (Blueprint $table) {
            $table->unsignedBigInteger('navigation_panel_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('navigation_panel_user', function (Blueprint $table) {
            $table->unsignedBigInteger('navigation_panel_id');
            $table->unsignedBigInteger('user_id');
        });

        Schema::create('memos', function (Blueprint $table) {
            $table->id();
            $table->string('memo_number');
            $table->foreignId('requesting_officer_id')->nullable();
            $table->string('path_type');
            $table->string('memo_type');
            $table->string('status');
            $table->timestamps();
        });

        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->string('module_type');
            $table->unsignedBigInteger('module_id');
            $table->integer('step_order');
            $table->string('role_required');
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('decision')->nullable();
            $table->string('status');
            $table->text('comment')->nullable();
            $table->timestamp('action_time')->nullable();
            $table->timestamps();
        });

        Schema::create('task_delegations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_action_id');
            $table->foreignId('delegated_by');
            $table->foreignId('delegated_to');
            $table->text('reason');
            $table->string('status');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('system_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('title');
            $table->text('message');
            $table->string('category');
            $table->string('module_type')->nullable();
            $table->unsignedBigInteger('module_id')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        foreach ([
            'system_notifications',
            'task_delegations',
            'approval_actions',
            'memos',
            'acting_assignments',
            'navigation_panel_user',
            'navigation_panel_role',
            'navigation_panels',
            'users',
            'roles',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_salary_grade_does_not_grant_global_access(): void
    {
        $role = Role::create(['name' => 'Requesting Officer']);
        $user = User::factory()->create([
            'role_id' => $role->id,
            'government_grade' => 'LGSS10',
            'erp_level' => 5,
        ]);

        $this->assertFalse($user->hasGlobalAccess());
        $this->assertTrue($user->ownTransactionsOnly());
    }

    public function test_requesting_officer_can_only_view_own_transactions(): void
    {
        $role = Role::create(['name' => 'Requesting Officer']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->assertFalse($user->canViewAllTransactions());
        $this->assertFalse($user->canViewDepartmentTransactions());
        $this->assertTrue($user->ownTransactionsOnly());
    }

    public function test_hod_has_department_access_but_not_global_access(): void
    {
        $role = Role::create(['name' => 'HOD']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->assertFalse($user->canViewAllTransactions());
        $this->assertTrue($user->canViewDepartmentTransactions());
        $this->assertFalse($user->ownTransactionsOnly());
    }

    public function test_hod_gets_global_access_when_acting_as_principal_officer(): void
    {
        $role = Role::create(['name' => 'HOD']);
        $user = User::factory()->create(['role_id' => $role->id]);

        ActingAssignment::create([
            'role_name' => 'Council Secretary',
            'acting_user_id' => $user->id,
            'start_date' => today()->subDay(),
            'end_date' => today()->addDay(),
            'reason' => 'Acting as Principal Officer.',
            'is_active' => true,
        ]);

        $this->assertTrue($user->canViewAllTransactions());
    }

    public function test_audit_and_system_admin_have_global_access(): void
    {
        $auditorRole = Role::create(['name' => 'Internal Auditor']);
        $adminRole = Role::create(['name' => 'System Admin']);
        $auditor = User::factory()->create(['role_id' => $auditorRole->id]);
        $admin = User::factory()->create(['role_id' => $adminRole->id]);

        $this->assertTrue($auditor->canViewAllTransactions());
        $this->assertTrue($admin->canViewAllTransactions());
    }

    public function test_expired_principal_officer_appointment_does_not_grant_global_access(): void
    {
        $role = Role::create(['name' => 'HOD']);
        $user = User::factory()->create(['role_id' => $role->id]);

        ActingAssignment::create([
            'role_name' => 'Council Secretary',
            'acting_user_id' => $user->id,
            'start_date' => today()->subDays(10),
            'end_date' => today()->subDay(),
            'reason' => 'Expired appointment.',
            'is_active' => true,
        ]);

        $this->assertFalse($user->canViewAllTransactions());
        $this->assertTrue($user->canViewDepartmentTransactions());
    }

    public function test_active_acting_appointment_grants_effective_role(): void
    {
        $role = Role::create(['name' => 'Finance Officer']);
        $user = User::factory()->create(['role_id' => $role->id]);

        ActingAssignment::create([
            'role_name' => 'Director Finance',
            'acting_user_id' => $user->id,
            'start_date' => today()->subDay(),
            'end_date' => today()->addDay(),
            'reason' => 'Director is away.',
            'is_active' => true,
        ]);

        $this->assertTrue($user->hasEffectiveRole('Director Finance'));
        $this->assertTrue($user->canDelegateAuthority());
    }

    public function test_hod_can_delegate_a_pending_approval_task(): void
    {
        $hodRole = Role::create(['name' => 'HOD']);
        $officerRole = Role::create(['name' => 'Requesting Officer']);
        $hod = User::factory()->create(['role_id' => $hodRole->id]);
        $officer = User::factory()->create(['role_id' => $officerRole->id]);

        $memo = Memo::create([
            'memo_number' => 'MEM-TEST-001',
            'requesting_officer_id' => $officer->id,
            'path_type' => 'PATH_A',
            'memo_type' => 'General',
            'status' => 'Pending HOD',
        ]);

        $action = ApprovalAction::create([
            'module_type' => 'memo',
            'module_id' => $memo->id,
            'step_order' => 1,
            'role_required' => 'HOD',
            'status' => 'Pending',
        ]);

        $workflowPanelId = Schema::getConnection()
            ->table('navigation_panels')
            ->insertGetId([
                'name' => 'Workflow',
                'slug' => 'workflow',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        $hodRole->navigationPanels()->attach($workflowPanelId);

        $response = $this->actingAs($hod)->post(
            route('memos.delegate', $memo),
            [
                'delegated_to' => $officer->id,
                'reason' => 'Please review this memo while I attend a meeting.',
            ]
        );

        $response->assertRedirect();
        $this->assertSame($officer->id, $action->fresh()->assigned_to);
        $this->assertDatabaseHas('task_delegations', [
            'approval_action_id' => $action->id,
            'delegated_by' => $hod->id,
            'delegated_to' => $officer->id,
            'status' => 'Active',
        ]);
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $officer->id,
            'title' => 'Approval Task Delegated',
        ]);
    }

    public function test_internal_auditor_can_delegate_to_assistant_auditor(): void
    {
        $auditorRole = Role::create(['name' => 'Internal Auditor']);
        $assistantRole = Role::create(['name' => 'Assistant Auditor']);
        $requesterRole = Role::create(['name' => 'Requesting Officer']);
        $auditor = User::factory()->create(['role_id' => $auditorRole->id]);
        $assistant = User::factory()->create(['role_id' => $assistantRole->id]);
        $requester = User::factory()->create(['role_id' => $requesterRole->id]);

        $memo = Memo::create([
            'memo_number' => 'MEM-AUDIT-001',
            'requesting_officer_id' => $requester->id,
            'path_type' => 'PATH_A',
            'memo_type' => 'Audit Review',
            'status' => 'Pending Internal Auditor',
        ]);

        $action = ApprovalAction::create([
            'module_type' => 'memo',
            'module_id' => $memo->id,
            'step_order' => 2,
            'role_required' => 'Internal Auditor',
            'status' => 'Pending',
        ]);

        $workflowPanelId = Schema::getConnection()
            ->table('navigation_panels')
            ->insertGetId([
                'name' => 'Workflow',
                'slug' => 'workflow',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        $auditorRole->navigationPanels()->attach($workflowPanelId);

        $response = $this->actingAs($auditor)->post(
            route('memos.delegate', $memo),
            [
                'delegated_to' => $assistant->id,
                'reason' => 'Please perform the detailed audit review.',
            ]
        );

        $response->assertRedirect();
        $this->assertSame($assistant->id, $action->fresh()->assigned_to);
        $this->assertDatabaseHas('task_delegations', [
            'approval_action_id' => $action->id,
            'delegated_by' => $auditor->id,
            'delegated_to' => $assistant->id,
            'status' => 'Active',
        ]);
    }

    public function test_audit_assignment_cannot_be_delegated_to_non_assistant_auditor(): void
    {
        $auditorRole = Role::create(['name' => 'Internal Auditor']);
        $officerRole = Role::create(['name' => 'Requesting Officer']);
        $auditor = User::factory()->create(['role_id' => $auditorRole->id]);
        $officer = User::factory()->create(['role_id' => $officerRole->id]);

        $action = new ApprovalAction(['role_required' => 'Internal Auditor']);

        $this->assertFalse(
            $auditor->canDelegateApprovalTo($action, $officer)
        );
    }
}
