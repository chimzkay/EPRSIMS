@extends('layouts.app')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 md:flex-row md:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Employees</h1>
            <p class="mt-1 text-sm text-gray-600">
                System Admin employee master list and allowance beneficiary source.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.employees.create') }}"
               class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white hover:bg-blue-800">
                Add Single Employee
            </a>
            <a href="{{ route('admin.employees.bulk') }}"
               class="rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white hover:bg-indigo-800">
                Bulk Employees
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded-lg bg-green-100 px-4 py-3 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if(session('import_errors'))
        <div class="rounded-lg border border-amber-300 bg-amber-100 px-4 py-3 text-amber-900">
            <p class="font-semibold">Some rows were not imported:</p>
            <ul class="mt-2 list-disc pl-5 text-sm">
                @foreach(array_slice(session('import_errors'), 0, 20) as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            @if(count(session('import_errors')) > 20)
                <p class="mt-2 text-sm">
                    {{ count(session('import_errors')) - 20 }} additional rows were rejected.
                </p>
            @endif
        </div>
    @endif

    <form method="GET" action="{{ route('admin.employees.index') }}"
          class="rounded-2xl bg-gray-100 p-5 shadow">
        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-4">
            <input name="search" value="{{ request('search') }}"
                   placeholder="Search all employee details"
                   class="rounded-lg border-gray-300 xl:col-span-2">
            <input name="first_name" value="{{ request('first_name') }}"
                   placeholder="First name" class="rounded-lg border-gray-300">
            <input name="last_name" value="{{ request('last_name') }}"
                   placeholder="Last name" class="rounded-lg border-gray-300">
            <input name="position" value="{{ request('position') }}"
                   placeholder="Position" class="rounded-lg border-gray-300">
            <select name="employee_type" class="rounded-lg border-gray-300">
                <option value="">All employee types</option>
                @foreach($employeeTypes as $value => $label)
                    <option value="{{ $value }}" @selected(request('employee_type') === $value)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <select name="department_id" class="rounded-lg border-gray-300">
                <option value="">All departments</option>
                @foreach($departments as $department)
                    <option value="{{ $department->id }}"
                            @selected((string) request('department_id') === (string) $department->id)>
                        {{ $department->name }}{{ $department->code ? ' ('.$department->code.')' : '' }}
                    </option>
                @endforeach
            </select>
            <select name="division_id" class="rounded-lg border-gray-300">
                <option value="">All divisions</option>
                @foreach($divisions as $division)
                    <option value="{{ $division->id }}"
                            @selected((string) request('division_id') === (string) $division->id)>
                        {{ $division->name }}
                    </option>
                @endforeach
            </select>
            <select name="gender" class="rounded-lg border-gray-300">
                <option value="">All genders</option>
                @foreach($genders as $gender)
                    <option value="{{ $gender }}" @selected(request('gender') === $gender)>
                        {{ $gender }}
                    </option>
                @endforeach
            </select>
            <select name="grade" class="rounded-lg border-gray-300">
                <option value="">All grades</option>
                @foreach($grades as $grade)
                    <option value="{{ $grade }}" @selected(request('grade') === $grade)>
                        {{ $grade }}
                    </option>
                @endforeach
            </select>
            <select name="payroll_type" class="rounded-lg border-gray-300">
                <option value="">All payroll types</option>
                @foreach($payrollTypes as $payrollType)
                    <option value="{{ $payrollType }}"
                            @selected(request('payroll_type') === $payrollType)>
                        {{ $payrollType }}
                    </option>
                @endforeach
            </select>
            <select name="payment_method" class="rounded-lg border-gray-300">
                <option value="">All payment methods</option>
                @foreach($paymentMethods as $method)
                    <option value="{{ $method }}" @selected(request('payment_method') === $method)>
                        {{ $method }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="mt-4 flex gap-2">
            <button class="rounded-lg bg-blue-700 px-5 py-2 font-semibold text-white">
                Search and Filter
            </button>
            <a href="{{ route('admin.employees.index') }}"
               class="rounded-lg border border-gray-400 bg-white px-5 py-2 font-semibold text-gray-700">
                Clear
            </a>
        </div>
    </form>

    <div class="min-h-[620px] overflow-hidden rounded-2xl bg-gray-100 shadow">
        <div class="flex items-center justify-between border-b border-gray-300 px-5 py-4">
            <h2 class="font-bold text-gray-900">Employee List</h2>
            <span class="rounded-full bg-blue-100 px-3 py-1 text-sm font-semibold text-blue-800">
                {{ $employees->total() }} employees
            </span>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm">Employee</th>
                        <th class="px-4 py-3 text-left text-sm">Position</th>
                        <th class="px-4 py-3 text-left text-sm">Type</th>
                        <th class="px-4 py-3 text-left text-sm">Department</th>
                        <th class="px-4 py-3 text-left text-sm">Division</th>
                        <th class="px-4 py-3 text-left text-sm">Payroll Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300 bg-gray-100">
                    @forelse($employees as $employee)
                        <tr>
                            <td class="px-4 py-4 font-semibold text-gray-900">
                                {{ $employee->first_name }} {{ $employee->last_name }}
                                <div class="text-xs font-normal text-gray-600">
                                    {{ $employee->employee_number ?: 'No employee number' }}
                                    @if($employee->gender) | {{ $employee->gender }} @endif
                                </div>
                            </td>
                            <td class="px-4 py-4 text-gray-700">{{ $employee->position ?: '-' }}</td>
                            <td class="px-4 py-4 text-gray-700">
                                {{ $employeeTypes[$employee->employee_type] ?? ucfirst($employee->employee_type) }}
                            </td>
                            <td class="px-4 py-4 text-gray-700">
                                {{ $employee->department?->name ?: '-' }}
                            </td>
                            <td class="px-4 py-4 text-gray-700">
                                {{ $employee->division?->name ?: '-' }}
                            </td>
                            <td class="px-4 py-4 text-sm text-gray-600">
                                <div>{{ $employee->grade ?: 'No grade' }}</div>
                                <div>{{ $employee->payment_method ?: '-' }}</div>
                                @if($employee->basic_rate !== null)
                                    <div>ZMW {{ number_format($employee->basic_rate, 2) }}</div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-14 text-center text-gray-500">
                                No employees match the selected filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-gray-300 px-5 py-4">
            {{ $employees->links() }}
        </div>
    </div>
</div>
@endsection
