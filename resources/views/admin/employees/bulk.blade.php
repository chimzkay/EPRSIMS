@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-4xl">
    <div class="mb-6 flex flex-col justify-between gap-3 md:flex-row md:items-center">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Bulk Employees</h1>
            <p class="mt-1 text-sm text-gray-600">Import multiple employee records from CSV.</p>
        </div>
        <a href="{{ route('admin.employees.index') }}"
           class="rounded-lg border border-gray-400 px-4 py-2 text-center font-semibold text-gray-700">
            Employee List
        </a>
    </div>

    @if($errors->any())
        <div class="mb-4 rounded-lg bg-red-100 px-4 py-3 text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mb-5 rounded-2xl bg-gray-100 p-6 shadow">
        <h2 class="font-bold text-gray-900">1. Download the template</h2>
        <p class="mt-2 text-sm text-gray-600">
            Keep the headings unchanged. Departments and divisions may use their EWAMS code or full name.
            Valid employee types are staff, councillor, and committee.
        </p>
        <a href="{{ route('admin.employees.template') }}"
           class="mt-4 inline-block rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white">
            Download CSV Template
        </a>
    </div>

    <form method="POST" action="{{ route('admin.employees.bulk.store') }}"
          enctype="multipart/form-data"
          class="rounded-2xl bg-gray-100 p-6 shadow">
        @csrf
        <h2 class="font-bold text-gray-900">2. Upload completed template</h2>
        <label class="mt-4 block">
            <span class="text-sm font-semibold">Employee CSV File</span>
            <input type="file" name="employees_file" accept=".csv,text/csv" required
                   class="mt-2 block w-full rounded-lg border border-gray-300 bg-white p-3">
        </label>
        <p class="mt-3 text-sm text-gray-600">
            Valid rows are imported. Invalid rows are skipped and listed after processing.
            Maximum file size is 5 MB.
        </p>
        <div class="mt-6 flex justify-end">
            <button class="rounded-lg bg-blue-700 px-6 py-2 font-semibold text-white hover:bg-blue-800">
                Import Employees
            </button>
        </div>
    </form>
</div>
@endsection
