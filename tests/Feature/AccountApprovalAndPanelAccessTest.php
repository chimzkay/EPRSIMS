<?php

namespace Tests\Feature;

use App\Models\NavigationPanel;
use App\Models\NavigationGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AccountApprovalAndPanelAccessTest extends TestCase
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
            $table->foreignId('department_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_approved')->default(true);
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->boolean('panels_customized')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('navigation_panels', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('navigation_group_id')->nullable();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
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

        Schema::create('navigation_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('navigation_group_role', function (Blueprint $table) {
            $table->unsignedBigInteger('navigation_group_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('department_navigation_group', function (Blueprint $table) {
            $table->unsignedBigInteger('navigation_group_id');
            $table->unsignedBigInteger('department_id');
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('navigation_panel_user');
        Schema::dropIfExists('navigation_panel_role');
        Schema::dropIfExists('department_navigation_group');
        Schema::dropIfExists('navigation_group_role');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('navigation_panels');
        Schema::dropIfExists('navigation_groups');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');

        parent::tearDown();
    }

    public function test_self_registration_creates_a_pending_account(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pending User',
            'email' => 'pending@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'email' => 'pending@example.com',
            'is_approved' => false,
        ]);
    }

    public function test_pending_account_cannot_log_in(): void
    {
        User::create([
            'name' => 'Pending User',
            'email' => 'pending@example.com',
            'password' => Hash::make('password'),
            'is_approved' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'pending@example.com',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_panels_override_role_default_panels(): void
    {
        $role = Role::create(['name' => 'Requesting Officer']);
        $dashboard = NavigationPanel::create([
            'name' => 'Dashboard',
            'slug' => 'dashboard',
        ]);
        $memos = NavigationPanel::create([
            'name' => 'Memos',
            'slug' => 'memos',
        ]);
        $role->navigationPanels()->attach([$dashboard->id, $memos->id]);

        $user = User::create([
            'name' => 'Approved User',
            'email' => 'approved@example.com',
            'password' => Hash::make('password'),
            'role_id' => $role->id,
            'is_approved' => true,
        ]);

        $this->assertTrue($user->canAccessPanel('dashboard'));
        $this->assertTrue($user->canAccessPanel('memos'));

        $user->update(['panels_customized' => true]);
        $user->navigationPanels()->sync([$dashboard->id]);

        $this->assertTrue($user->fresh()->canAccessPanel('dashboard'));
        $this->assertFalse($user->fresh()->canAccessPanel('memos'));
    }

    public function test_department_navigation_group_grants_its_panels(): void
    {
        $departmentId = Schema::getConnection()
            ->table('departments')
            ->insertGetId([
                'name' => 'Finance',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        $group = NavigationGroup::create([
            'name' => 'Finance',
            'slug' => 'finance',
            'is_active' => true,
        ]);
        $panel = NavigationPanel::create([
            'navigation_group_id' => $group->id,
            'name' => 'Workflow',
            'slug' => 'workflow',
            'is_active' => true,
        ]);
        $group->departments()->attach($departmentId);

        $user = User::create([
            'name' => 'Finance User',
            'email' => 'finance@example.com',
            'password' => Hash::make('password'),
            'department_id' => $departmentId,
            'is_approved' => true,
        ]);

        $this->assertTrue($user->canAccessPanel($panel->slug));
    }

    public function test_group_role_assignment_controls_grouped_panel_access(): void
    {
        $role = Role::create(['name' => 'Finance Officer']);
        $group = NavigationGroup::create([
            'name' => 'Finance',
            'slug' => 'finance',
            'is_active' => true,
        ]);
        $panel = NavigationPanel::create([
            'navigation_group_id' => $group->id,
            'name' => 'Workflow',
            'slug' => 'workflow',
            'is_active' => true,
        ]);
        $role->navigationPanels()->attach($panel->id);
        $group->roles()->attach($role->id);

        $user = User::create([
            'name' => 'Finance User',
            'email' => 'role-group@example.com',
            'password' => Hash::make('password'),
            'role_id' => $role->id,
            'is_approved' => true,
        ]);

        $this->assertTrue($user->canAccessPanel('workflow'));

        $group->roles()->detach($role->id);

        $this->assertFalse($user->canAccessPanel('workflow'));
    }
}
