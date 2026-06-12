<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Division;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeManagementController extends Controller
{
    public function index(Request $request): View
    {
        $employees = Employee::with(['department', 'division'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->string('search')->toString());
                $query->where(function ($filtered) use ($search) {
                    $filtered->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('employee_number', 'like', "%{$search}%")
                        ->orWhere('position', 'like', "%{$search}%")
                        ->orWhere('employee_type', 'like', "%{$search}%")
                        ->orWhere('nrc_number', 'like', "%{$search}%")
                        ->orWhere('social_security_number', 'like', "%{$search}%")
                        ->orWhere('gender', 'like', "%{$search}%")
                        ->orWhere('grade', 'like', "%{$search}%")
                        ->orWhere('payroll_type', 'like', "%{$search}%")
                        ->orWhere('payment_method', 'like', "%{$search}%")
                        ->orWhere('source_department_code', 'like', "%{$search}%")
                        ->orWhere('source_division_code', 'like', "%{$search}%")
                        ->orWhereHas('department', fn ($department) =>
                            $department->where('name', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%"))
                        ->orWhereHas('division', fn ($division) =>
                            $division->where('name', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('first_name'), fn ($query) =>
                $query->where('first_name', 'like', '%'
                    . trim($request->string('first_name')->toString()) . '%'))
            ->when($request->filled('last_name'), fn ($query) =>
                $query->where('last_name', 'like', '%'
                    . trim($request->string('last_name')->toString()) . '%'))
            ->when($request->filled('position'), fn ($query) =>
                $query->where('position', 'like', '%'
                    . trim($request->string('position')->toString()) . '%'))
            ->when($request->filled('employee_type'), fn ($query) =>
                $query->where(
                    'employee_type',
                    $request->string('employee_type')->toString()
                ))
            ->when($request->filled('department_id'), fn ($query) =>
                $query->where('department_id', $request->integer('department_id')))
            ->when($request->filled('division_id'), fn ($query) =>
                $query->where('division_id', $request->integer('division_id')))
            ->when($request->filled('gender'), fn ($query) =>
                $query->where('gender', $request->string('gender')->toString()))
            ->when($request->filled('grade'), fn ($query) =>
                $query->where('grade', $request->string('grade')->toString()))
            ->when($request->filled('payroll_type'), fn ($query) =>
                $query->where(
                    'payroll_type',
                    $request->string('payroll_type')->toString()
                ))
            ->when($request->filled('payment_method'), fn ($query) =>
                $query->where(
                    'payment_method',
                    $request->string('payment_method')->toString()
                ))
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->paginate(25)
            ->withQueryString();

        return view('admin.employees.index', [
            'employees' => $employees,
            'departments' => $this->departments(),
            'divisions' => $this->divisions(),
            'employeeTypes' => $this->employeeTypes(),
            'grades' => Employee::whereNotNull('grade')
                ->distinct()->orderBy('grade')->pluck('grade'),
            'genders' => Employee::whereNotNull('gender')
                ->distinct()->orderBy('gender')->pluck('gender'),
            'payrollTypes' => Employee::whereNotNull('payroll_type')
                ->distinct()->orderBy('payroll_type')->pluck('payroll_type'),
            'paymentMethods' => Employee::whereNotNull('payment_method')
                ->distinct()->orderBy('payment_method')->pluck('payment_method'),
        ]);
    }

    public function create(): View
    {
        return view('admin.employees.create', [
            'departments' => $this->departments(),
            'divisions' => $this->divisions(),
            'employeeTypes' => $this->employeeTypes(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Employee::create($this->validateEmployee($request->all()));

        return redirect()
            ->route('admin.employees.index')
            ->with('success', 'Employee added successfully.');
    }

    public function bulkCreate(): View
    {
        return view('admin.employees.bulk');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, [
                'first_name',
                'last_name',
                'position',
                'employee_type',
                'department_code_or_name',
                'division_code_or_name',
            ]);
            fputcsv($stream, [
                'Kelvin',
                'Kawina',
                'ICT Officer',
                'staff',
                'HRA',
                'DIV-I',
            ]);
            fclose($stream);
        }, 'ewams-employee-import-template.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $request->validate([
            'employees_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $stream = fopen($request->file('employees_file')->getRealPath(), 'r');
        $headers = fgetcsv($stream);

        if (! $headers) {
            return back()->withErrors(['employees_file' => 'The CSV file is empty.']);
        }

        $headers = array_map(
            fn ($header) => strtolower(trim((string) $header)),
            $headers
        );
        $required = [
            'first_name',
            'last_name',
            'position',
            'employee_type',
            'department_code_or_name',
            'division_code_or_name',
        ];

        if (array_diff($required, $headers)) {
            fclose($stream);

            return back()->withErrors([
                'employees_file' => 'Use the EWAMS employee CSV template without changing its headings.',
            ]);
        }

        $imported = 0;
        $rowNumber = 1;
        $errors = [];

        DB::beginTransaction();

        while (($row = fgetcsv($stream)) !== false) {
            $rowNumber++;

            if (! array_filter($row, fn ($value) => trim((string) $value) !== '')) {
                continue;
            }

            $row = array_pad($row, count($headers), null);
            $data = array_combine($headers, array_slice($row, 0, count($headers)));
            $department = $this->resolveDepartment(
                $data['department_code_or_name'] ?? null
            );
            $division = $this->resolveDivision(
                $data['division_code_or_name'] ?? null
            );

            $employeeData = [
                'first_name' => trim((string) ($data['first_name'] ?? '')),
                'last_name' => trim((string) ($data['last_name'] ?? '')),
                'position' => trim((string) ($data['position'] ?? '')),
                'employee_type' => strtolower(trim(
                    (string) ($data['employee_type'] ?? '')
                )),
                'department_id' => $department?->id,
                'division_id' => $division?->id,
            ];

            $validator = Validator::make($employeeData, $this->employeeRules());

            if (! $department) {
                $validator->errors()->add(
                    'department_id',
                    'Department code or name was not found.'
                );
            }

            if (
                trim((string) ($data['division_code_or_name'] ?? '')) !== ''
                && ! $division
            ) {
                $validator->errors()->add(
                    'division_id',
                    'Division code or name was not found.'
                );
            }

            if ($validator->errors()->isNotEmpty()) {
                $errors[] = "Row {$rowNumber}: "
                    . $validator->errors()->all()[0];
                continue;
            }

            Employee::create($employeeData);
            $imported++;
        }

        fclose($stream);
        DB::commit();

        return redirect()
            ->route('admin.employees.index')
            ->with('success', "{$imported} employees imported successfully.")
            ->with('import_errors', $errors);
    }

    private function validateEmployee(array $data): array
    {
        return Validator::make($data, $this->employeeRules())->validate();
    }

    private function employeeRules(): array
    {
        return [
            'employee_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('employees', 'employee_number'),
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date'],
            'date_of_engagement' => ['nullable', 'date'],
            'nrc_number' => ['nullable', 'string', 'max:50'],
            'social_security_number' => ['nullable', 'string', 'max:50'],
            'leave_balance' => ['nullable', 'numeric', 'min:0'],
            'gender' => ['nullable', Rule::in(['Male', 'Female', 'Other'])],
            'basic_rate' => ['nullable', 'numeric', 'min:0'],
            'payroll_type' => ['nullable', 'string', 'max:50'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'grade' => ['nullable', 'string', 'max:50'],
            'position' => ['required', 'string', 'max:150'],
            'employee_type' => [
                'required',
                Rule::in(array_keys($this->employeeTypes())),
            ],
            'department_id' => ['required', 'exists:departments,id'],
            'division_id' => ['nullable', 'exists:divisions,id'],
        ];
    }

    private function resolveDepartment(?string $value): ?Department
    {
        $value = trim((string) $value);

        return Department::where('code', $value)
            ->orWhere('name', $value)
            ->first();
    }

    private function resolveDivision(?string $value): ?Division
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        return Division::where('code', $value)
            ->orWhere('name', $value)
            ->first();
    }

    private function departments()
    {
        return Department::where('is_active', true)->orderBy('name')->get();
    }

    private function divisions()
    {
        return Division::where('is_active', true)->orderBy('name')->get();
    }

    private function employeeTypes(): array
    {
        return [
            'staff' => 'Staff',
            'councillor' => 'Councillor',
            'committee' => 'Committee Member',
        ];
    }
}
