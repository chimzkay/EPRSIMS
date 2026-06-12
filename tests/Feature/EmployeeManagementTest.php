<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Division;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EmployeeManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware();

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
            $table->foreignId('department_id')->nullable();
            $table->foreignId('division_id')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('position')->nullable();
            $table->string('employee_type');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('employees');
        Schema::dropIfExists('divisions');
        Schema::dropIfExists('departments');

        parent::tearDown();
    }

    public function test_system_admin_can_add_a_single_employee(): void
    {
        $department = $this->department();
        $division = $this->division();

        $response = $this->post(route('admin.employees.store'), [
            'first_name' => 'Kelvin',
            'last_name' => 'Kawina',
            'position' => 'ICT Officer',
            'employee_type' => 'staff',
            'department_id' => $department->id,
            'division_id' => $division->id,
        ]);

        $response->assertRedirect(route('admin.employees.index'));
        $this->assertDatabaseHas('employees', [
            'first_name' => 'Kelvin',
            'last_name' => 'Kawina',
            'department_id' => $department->id,
            'division_id' => $division->id,
        ]);
    }

    public function test_bulk_csv_resolves_department_and_division_codes(): void
    {
        $department = $this->department();
        $division = $this->division();
        $csv = implode("\n", [
            'first_name,last_name,position,employee_type,department_code_or_name,division_code_or_name',
            'Mary,Banda,Accounts Assistant,staff,HRA,DIV-I',
        ]);

        $response = $this->post(route('admin.employees.bulk.store'), [
            'employees_file' => UploadedFile::fake()
                ->createWithContent('employees.csv', $csv),
        ]);

        $response->assertRedirect(route('admin.employees.index'));
        $response->assertSessionHas('success', '1 employees imported successfully.');
        $this->assertDatabaseHas('employees', [
            'first_name' => 'Mary',
            'last_name' => 'Banda',
            'department_id' => $department->id,
            'division_id' => $division->id,
        ]);
    }

    private function department(): Department
    {
        return Department::create([
            'name' => 'Human Resource & Administration',
            'category' => 'core_council',
            'code' => 'HRA',
            'is_active' => true,
        ]);
    }

    private function division(): Division
    {
        return Division::create([
            'name' => 'Division I',
            'code' => 'DIV-I',
            'is_active' => true,
        ]);
    }
}
