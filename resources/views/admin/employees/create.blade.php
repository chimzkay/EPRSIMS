@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Add Single Employee</h1>
            <p class="mt-1 text-sm text-gray-600">Create one employee master record.</p>
        </div>
        <a href="{{ route('admin.employees.index') }}"
           class="rounded-lg border border-gray-400 px-4 py-2 font-semibold text-gray-700">
            Employee List
        </a>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('admin.employees.store') }}"
          class="rounded-2xl bg-gray-100 p-6 shadow">
        @csrf
        <div class="grid gap-5 md:grid-cols-2">
            <label>
                <span class="text-sm font-semibold">Employee Number</span>
                <input name="employee_number" value="{{ old('employee_number') }}"
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">First Name</span>
                <input name="first_name" value="{{ old('first_name') }}" required
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">Last Name</span>
                <input name="last_name" value="{{ old('last_name') }}" required
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">Date of Birth</span>
                <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}"
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">Date of Engagement</span>
                <input type="date" name="date_of_engagement"
                       value="{{ old('date_of_engagement') }}"
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">NRC Number</span>
                <input name="nrc_number" value="{{ old('nrc_number') }}"
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">Social Security Number</span>
                <input name="social_security_number"
                       value="{{ old('social_security_number') }}"
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">Gender</span>
                <select name="gender" class="mt-1 w-full rounded-lg border-gray-300">
                    <option value="">Select gender</option>
                    @foreach(['Male', 'Female', 'Other'] as $gender)
                        <option value="{{ $gender }}" @selected(old('gender') === $gender)>
                            {{ $gender }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="text-sm font-semibold">Grade</span>
                <input name="grade" value="{{ old('grade') }}"
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">Basic Rate (ZMW)</span>
                <input type="number" min="0" step="0.01" name="basic_rate"
                       value="{{ old('basic_rate') }}"
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">Leave Balance</span>
                <input type="number" min="0" step="0.01" name="leave_balance"
                       value="{{ old('leave_balance') }}"
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">Payroll Type</span>
                <input name="payroll_type" value="{{ old('payroll_type', 'Monthly') }}"
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">Payment Method</span>
                <input name="payment_method" value="{{ old('payment_method', 'Bank') }}"
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">Position</span>
                <input name="position" value="{{ old('position') }}" required
                       class="mt-1 w-full rounded-lg border-gray-300">
            </label>
            <label>
                <span class="text-sm font-semibold">Employee Type</span>
                <select name="employee_type" required class="mt-1 w-full rounded-lg border-gray-300">
                    <option value="">Select type</option>
                    @foreach($employeeTypes as $value => $label)
                        <option value="{{ $value }}" @selected(old('employee_type') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="text-sm font-semibold">Department</span>
                <select name="department_id" required class="mt-1 w-full rounded-lg border-gray-300">
                    <option value="">Select department</option>
                    @foreach($departments as $department)
                        <option value="{{ $department->id }}"
                                @selected((string) old('department_id') === (string) $department->id)>
                            {{ $department->name }}{{ $department->code ? ' ('.$department->code.')' : '' }}
                        </option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="text-sm font-semibold">Employee Division</span>
                <select name="division_id" class="mt-1 w-full rounded-lg border-gray-300">
                    <option value="">No division</option>
                    @foreach($divisions as $division)
                        <option value="{{ $division->id }}"
                                @selected((string) old('division_id') === (string) $division->id)>
                            {{ $division->name }}{{ $division->code ? ' ('.$division->code.')' : '' }}
                        </option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="mt-6 flex justify-end">
            <button class="rounded-lg bg-blue-700 px-6 py-2 font-semibold text-white hover:bg-blue-800">
                Add Employee
            </button>
        </div>
    </form>
</div>
@endsection
