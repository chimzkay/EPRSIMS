<?php

namespace Tests\Feature;

use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SystemNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_approved')->default(true);
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->boolean('panels_customized')->default(false);
            $table->string('signature_type')->default('system');
            $table->longText('signature_data')->nullable();
            $table->foreignId('role_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('system_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('title');
            $table->text('message');
            $table->string('category')->default('System');
            $table->string('module_type')->nullable();
            $table->unsignedBigInteger('module_id')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('navigation_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('navigation_panels', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('navigation_group_id')->nullable();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('route_name')->nullable();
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

        Schema::create('navigation_group_role', function (Blueprint $table) {
            $table->unsignedBigInteger('navigation_group_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('department_navigation_group', function (Blueprint $table) {
            $table->unsignedBigInteger('navigation_group_id');
            $table->unsignedBigInteger('department_id');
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
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('acting_assignments');
        Schema::dropIfExists('department_navigation_group');
        Schema::dropIfExists('navigation_group_role');
        Schema::dropIfExists('navigation_panel_user');
        Schema::dropIfExists('navigation_panel_role');
        Schema::dropIfExists('navigation_panels');
        Schema::dropIfExists('navigation_groups');
        Schema::dropIfExists('system_notifications');
        Schema::dropIfExists('users');
        Schema::dropIfExists('roles');

        parent::tearDown();
    }

    public function test_user_can_mark_own_notification_as_read(): void
    {
        $user = User::factory()->create();
        $notification = $this->createNotification($user);

        $response = $this
            ->actingAs($user)
            ->post(route('notifications.read', $notification));

        $response->assertRedirect();
        $this->assertDatabaseHas('system_notifications', [
            'id' => $notification->id,
            'is_read' => true,
        ]);
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $notification = $this->createNotification($otherUser);

        $response = $this
            ->actingAs($user)
            ->post(route('notifications.read', $notification));

        $response->assertForbidden();
        $this->assertFalse($notification->fresh()->is_read);
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_user_can_mark_all_own_notifications_as_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $firstNotification = $this->createNotification($user);
        $secondNotification = $this->createNotification($user);
        $otherNotification = $this->createNotification($otherUser);

        $response = $this
            ->actingAs($user)
            ->post(route('notifications.read-all'));

        $response->assertRedirect();
        $this->assertTrue($firstNotification->fresh()->is_read);
        $this->assertTrue($secondNotification->fresh()->is_read);
        $this->assertNotNull($firstNotification->fresh()->read_at);
        $this->assertFalse($otherNotification->fresh()->is_read);
    }

    public function test_status_returns_only_the_authenticated_users_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $first = $this->createNotification($user);
        $latest = $this->createNotification($user);
        $this->createNotification($otherUser);
        $first->markAsRead();

        $response = $this
            ->actingAs($user)
            ->getJson(route('notifications.status'));

        $response
            ->assertOk()
            ->assertJson([
                'unread_count' => 1,
                'latest_id' => $latest->id,
            ]);
    }

    public function test_opening_memo_notification_marks_it_read_and_redirects(): void
    {
        $user = User::factory()->create();
        $notification = $this->createNotification($user, [
            'module_type' => 'memo',
            'module_id' => 42,
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('notifications.open', $notification));

        $response->assertRedirect(route('memos.show', 42));
        $this->assertTrue($notification->fresh()->is_read);
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_notification_inbox_displays_category_and_open_memo_link(): void
    {
        $user = User::factory()->create();
        $this->createNotification($user, [
            'title' => 'Memo Returned',
            'category' => SystemNotification::CATEGORY_RETURN,
            'module_type' => 'memo',
            'module_id' => 42,
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('notifications.index'));

        $response
            ->assertOk()
            ->assertSee('Memo Returned')
            ->assertSee(SystemNotification::CATEGORY_RETURN)
            ->assertSee('Open Memo');
    }

    private function createNotification(
        User $user,
        array $attributes = []
    ): SystemNotification {
        return SystemNotification::create(array_merge([
            'user_id' => $user->id,
            'title' => 'New Memo Approval',
            'message' => 'A memo requires your approval.',
            'category' => SystemNotification::CATEGORY_APPROVAL,
        ], $attributes));
    }
}
