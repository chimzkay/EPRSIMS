<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAccountApproved;
use App\Http\Middleware\EnsurePanelAccess;
use App\Models\Bank;
use App\Models\BankBranch;
use App\Models\Department;
use App\Models\Division;
use App\Models\Memo;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InlineClaimPartyCreationTest extends TestCase
{
    private User $user;

    private Memo $memo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware([
            EnsureAccountApproved::class,
            EnsurePanelAccess::class,
        ]);
        $this->createTables();

        DB::table('users')->insert([
            'id' => 1,
            'name' => 'Requesting Officer',
            'email' => 'requester@example.test',
            'password' => bcrypt('password'),
            'is_approved' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->user = User::findOrFail(1);
        $this->actingAs($this->user);

        $this->memo = Memo::create([
            'memo_number' => 'MEMO-TEST-001',
            'requesting_officer_id' => $this->user->id,
            'memo_type' => 'Allowances',
            'status' => 'Pending',
        ]);

        DB::table('approval_actions')->insert([
            'module_type' => 'memo',
            'module_id' => $this->memo->id,
            'role_required' => 'HOD',
            'status' => 'Pending',
            'step_order' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        foreach ([
            'beneficiaries',
            'beneficiary_categories',
            'bank_branches',
            'banks',
            'employees',
            'divisions',
            'departments',
            'approval_actions',
            'memos',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_requesting_officer_can_add_and_select_employee(): void
    {
        $department = Department::create([
            'name' => 'Finance',
            'category' => 'core_council',
            'code' => 'FIN',
            'is_active' => true,
        ]);
        $division = Division::create([
            'name' => 'Division I',
            'code' => 'DIV-I',
            'is_active' => true,
        ]);

        $response = $this->postJson(
            route('memos.claims.employees.store', $this->memo),
            [
                'first_name' => 'Mary',
                'last_name' => 'Banda',
                'position' => 'Accounts Assistant',
                'employee_type' => 'staff',
                'department_id' => $department->id,
                'division_id' => $division->id,
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('employee.first_name', 'Mary')
            ->assertJsonPath('employee.department.name', 'Finance');
        $this->assertDatabaseHas('employees', [
            'first_name' => 'Mary',
            'last_name' => 'Banda',
        ]);
    }

    public function test_requesting_officer_can_add_beneficiary_with_edited_sort_code(): void
    {
        $bank = Bank::create([
            'name' => 'Test Bank',
            'short_name' => 'TB',
            'is_active' => true,
        ]);
        $branch = BankBranch::create([
            'bank_id' => $bank->id,
            'name' => 'Main Branch',
            'sort_code' => '100001',
            'is_other' => false,
            'is_verified' => true,
            'is_active' => true,
        ]);

        $response = $this->postJson(
            route('memos.claims.beneficiaries.store', $this->memo),
            [
                'first_name' => 'John',
                'last_name' => 'Zulu',
                'designation' => 'Facilitator',
                'bank_id' => $bank->id,
                'bank_branch_id' => $branch->id,
                'bank_account_number' => '123456789',
                'bank_sort_code' => '100009',
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('beneficiary.first_name', 'John')
            ->assertJsonPath('beneficiary.bank_sort_code', '100009');
        $this->assertDatabaseHas('beneficiaries', [
            'first_name' => 'John',
            'last_name' => 'Zulu',
            'bank_sort_code' => '100009',
        ]);
    }

    private function createTables(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->boolean('is_approved')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('memos', function (Blueprint $table) {
            $table->id();
            $table->string('memo_number')->nullable();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('requesting_officer_id')->nullable();
            $table->string('memo_type')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
        });
        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->string('module_type');
            $table->unsignedBigInteger('module_id');
            $table->string('role_required');
            $table->string('status');
            $table->unsignedInteger('step_order');
            $table->timestamps();
        });
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category');
            $table->string('code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('department_id')->nullable();
            $table->unsignedBigInteger('division_id')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('position')->nullable();
            $table->string('employee_type');
            $table->timestamps();
        });
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('short_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('bank_branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bank_id');
            $table->string('name');
            $table->string('sort_code')->nullable();
            $table->boolean('is_other')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->string('source_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('beneficiary_categories', function (Blueprint $table) {
            $table->id();
            $table->string('category_name');
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
        });
        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('institution_name')->nullable();
            $table->string('designation')->nullable();
            $table->string('nrc_number')->nullable();
            $table->string('phone')->nullable();
            $table->unsignedBigInteger('bank_id')->nullable();
            $table->unsignedBigInteger('bank_branch_id')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_branch_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_sort_code')->nullable();
            $table->text('other_description')->nullable();
            $table->timestamps();
        });
    }
}
