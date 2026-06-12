@extends('layouts.app')

@section('content')

<div class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-center">
    <div>
        <h1 class="text-3xl font-bold text-gray-800">
            {{ $user->role?->name ?? 'User' }} Dashboard
        </h1>
        <p class="text-gray-500">Welcome back, {{ $user->name }}</p>
    </div>

    @if($user->hasEffectiveRole('Requesting Officer'))
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('dashboard', ['status' => 'Draft']) }}#recent-requests"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-blue-700 bg-white px-5 py-3 font-semibold text-blue-700 shadow hover:bg-blue-50">
                <i data-lucide="files" class="h-5 w-5"></i>
                Go to Draft Memos
            </a>
            <a href="{{ route('memos.create') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg bg-blue-700 px-5 py-3 font-semibold text-white shadow hover:bg-blue-800">
                <i data-lucide="file-plus-2" class="h-5 w-5"></i>
                Create Memo
            </a>
        </div>
    @endif
</div>

<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
    <button type="button"
            class="rounded-xl border-l-4 border-blue-700 bg-white p-4 text-left shadow"
            onclick="document.getElementById('pending-approvals').scrollIntoView({ behavior: 'smooth' })">
        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Pending Approvals</p>
        <div class="mt-1 flex items-center justify-between">
            <h2 class="text-2xl font-bold text-gray-800">{{ $kpis['pending_approvals'] }}</h2>
            <i data-lucide="inbox" class="h-6 w-6 text-blue-700"></i>
        </div>
        <p class="mt-1 text-xs font-semibold text-blue-700">Open inbox</p>
    </button>

    <div class="rounded-xl border-l-4 border-yellow-500 bg-white p-4 shadow">
        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Pending Requests</p>
        <h2 class="mt-1 text-2xl font-bold text-gray-800">
            {{ $kpis['pending_requests'] }}
        </h2>
        <p class="mt-1 text-xs font-semibold text-yellow-700">
            ZMW {{ number_format($kpis['pending_amount'], 2) }}
        </p>
    </div>

    <div class="rounded-xl border-l-4 border-green-600 bg-white p-4 shadow">
        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Paid Transactions</p>
        <h2 class="mt-1 text-2xl font-bold text-gray-800">
            {{ $kpis['paid_transactions'] }}
        </h2>
        <p class="mt-1 text-xs font-semibold text-green-700">
            ZMW {{ number_format($kpis['paid_amount'], 2) }}
        </p>
    </div>

    <div class="rounded-xl border-l-4 border-purple-600 bg-white p-4 shadow">
        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Filtered Results</p>
        <h2 class="mt-1 text-2xl font-bold text-gray-800">
            {{ $memos->total() }}
        </h2>
        <p class="mt-1 text-xs text-purple-700">Matching requests</p>
    </div>
</div>

<div class="flex flex-col">
@if($user->isSystemAdmin())
    <div class="order-3 mb-8 rounded-2xl bg-gray-100 p-6 shadow-md"
         style="order: 3">
        <div class="mb-5 flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div>
                <h2 class="text-xl font-bold text-gray-900">Employee List</h2>
                <p class="mt-1 text-sm text-gray-600">
                    {{ $employeeCount }} employees available for claims, allowances, and requisitions.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.employees.create') }}"
                   class="rounded-lg border border-blue-900 bg-blue-800 px-4 py-2 font-semibold text-white hover:bg-blue-900"
                   style="background-color: #1e40af; color: #ffffff">
                    Add Single Employee
                </a>
                <a href="{{ route('admin.employees.bulk') }}"
                   class="rounded-lg border border-indigo-900 bg-indigo-800 px-4 py-2 font-semibold text-white hover:bg-indigo-900"
                   style="background-color: #3730a3; color: #ffffff">
                    Bulk Employees
                </a>
                <a href="{{ route('admin.employees.index') }}"
                   class="rounded-lg border border-gray-400 bg-white px-4 py-2 font-semibold text-gray-700">
                    View and Search All
                </a>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border border-gray-300">
            <table class="min-w-full divide-y divide-gray-300">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-sm">Employee</th>
                        <th class="px-4 py-3 text-left text-sm">Position</th>
                        <th class="px-4 py-3 text-left text-sm">Department</th>
                        <th class="px-4 py-3 text-left text-sm">Division</th>
                        <th class="px-4 py-3 text-left text-sm">Type</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-300 bg-gray-100">
                    @forelse($dashboardEmployees as $employee)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-gray-900">
                                {{ $employee->first_name }} {{ $employee->last_name }}
                            </td>
                            <td class="px-4 py-3 text-gray-700">{{ $employee->position ?: '-' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $employee->department?->name ?: '-' }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $employee->division?->name ?: '-' }}</td>
                            <td class="px-4 py-3 capitalize text-gray-700">
                                {{ str_replace('_', ' ', $employee->employee_type) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center text-gray-500">
                                No employees have been added.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif

<div id="pending-approvals"
     x-data="{ open: {{ $pendingApprovals > 0 ? 'true' : 'false' }} }"
     class="order-1 mb-8 rounded-2xl bg-white shadow-md"
     style="order: 1">
    <button type="button"
            class="flex w-full items-center justify-between p-6 text-left"
            @click="open = !open">
        <div>
            <h2 class="text-xl font-bold text-gray-800">My Pending Approvals</h2>
            <p class="mt-1 text-sm text-gray-500">
                Open a memo directly at its current approval stage.
            </p>
        </div>
        <div class="flex items-center gap-3">
            <span class="rounded-full bg-yellow-100 px-3 py-1 text-sm font-semibold text-yellow-700">
                {{ $pendingApprovals }} Pending
            </span>
            <i data-lucide="chevron-down"
               class="h-5 w-5 transition"
               :class="{ 'rotate-180': open }"></i>
        </div>
    </button>

    <div x-cloak x-show="open" x-transition class="border-t border-gray-200 p-6">
        @forelse($pendingItems as $item)
            <div class="mb-3 flex flex-col justify-between gap-4 rounded-lg border p-4 md:flex-row md:items-center">
                <div>
                    <div class="font-semibold text-gray-800">
                        {{ $item->memo?->memo_number ?? 'Memo #' . $item->module_id }}
                    </div>
                    <div class="mt-1 text-sm text-gray-600">
                        {{ $item->memo?->memo_type ?? 'Memo' }}
                        · {{ $item->memo?->department?->name ?? 'No department' }}
                    </div>
                    <div class="mt-1 text-sm font-semibold text-amber-700">
                        Pending approval by {{ $item->role_required }}
                    </div>
                </div>

                <a href="{{ route('memos.show', $item->module_id) }}"
                   class="rounded border border-blue-900 bg-blue-800 px-4 py-2 text-center font-semibold text-white hover:bg-blue-900"
                   style="background-color: #1e40af; color: #ffffff">
                    Open Memo
                </a>
            </div>
        @empty
            <p class="text-gray-500">No pending approvals assigned.</p>
        @endforelse
    </div>
</div>

<div id="recent-requests"
     class="order-2 -mx-2 mb-8 min-h-[720px] scroll-mt-4 rounded-2xl bg-white p-6 shadow-md lg:-mx-4 lg:p-8"
     style="order: 2">
    <div class="mb-6">
        <h2 class="text-xl font-bold text-gray-800">Recent Requests</h2>
        <p class="mt-1 text-sm text-gray-500">
            View all memos, including requests that do not require procurement.
        </p>
    </div>

    <form method="GET"
          action="{{ route('dashboard') }}"
          class="mb-6 grid grid-cols-1 gap-3 md:grid-cols-3 xl:grid-cols-6">
        <select name="period" class="rounded border-gray-300">
            <option value="">All periods</option>
            <option value="today" @selected(request('period') === 'today')>Today</option>
            <option value="this_week" @selected(request('period') === 'this_week')>This week</option>
            <option value="this_month" @selected(request('period') === 'this_month')>This month</option>
            <option value="this_year" @selected(request('period') === 'this_year')>This year</option>
        </select>

        <select name="memo_type" class="rounded border-gray-300">
            <option value="">All memo types</option>
            @foreach($filterOptions['memo_types'] as $memoType)
                <option value="{{ $memoType }}" @selected(request('memo_type') === $memoType)>
                    {{ $memoType }}
                </option>
            @endforeach
        </select>

        <select name="requesting_officer" class="rounded border-gray-300">
            <option value="">All requesting officers</option>
            @foreach($filterOptions['officers'] as $officer)
                <option value="{{ $officer->id }}" @selected((string) request('requesting_officer') === (string) $officer->id)>
                    {{ $officer->name }}
                </option>
            @endforeach
        </select>

        <select name="department" class="rounded border-gray-300">
            <option value="">All departments</option>
            @foreach($filterOptions['departments'] as $department)
                <option value="{{ $department->id }}" @selected((string) request('department') === (string) $department->id)>
                    {{ $department->name }}
                </option>
            @endforeach
        </select>

        <select name="status" class="rounded border-gray-300">
            <option value="">All statuses</option>
            @foreach($filterOptions['statuses'] as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>
                    {{ $status }}
                </option>
            @endforeach
        </select>

        <select name="payee" class="rounded border-gray-300">
            <option value="">All payees</option>
            @foreach($filterOptions['payees'] as $payee)
                <option value="{{ $payee }}" @selected(request('payee') === $payee)>
                    {{ $payee }}
                </option>
            @endforeach
        </select>

        <div class="flex gap-2 md:col-span-3 xl:col-span-6">
            <button type="submit"
                    class="rounded border border-blue-900 bg-blue-800 px-5 py-2 font-semibold text-white hover:bg-blue-900"
                    style="background-color: #1e40af; color: #ffffff">
                Apply Filters
            </button>
            <a href="{{ route('dashboard') }}"
               class="rounded border border-gray-300 px-5 py-2 font-semibold text-gray-700 hover:bg-gray-50">
                Clear
            </a>
        </div>
    </form>

    <div class="min-h-[500px] overflow-x-auto">
        <table class="min-w-[1180px] w-full text-left text-sm">
            <thead>
                <tr class="border-b text-gray-600">
                    <th class="py-3 pr-4">Memo ID</th>
                    <th class="py-3 pr-4">Request / Current Stage</th>
                    <th class="py-3 pr-4">Officer</th>
                    <th class="py-3 pr-4">Department</th>
                    <th class="py-3 pr-4">Payee</th>
                    <th class="py-3 pr-4">Amount</th>
                    <th class="py-3 pr-4">Status</th>
                    <th class="py-3">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($memos as $memo)
                    @php
                        $pr = $memo->purchaseRequisitions->first();
                        $order = $pr?->purchaseOrders->first();
                        $paid = $pr?->isPaid() ?? false;
                        $amount = $pr?->total_estimated_amount
                            ?? $memo->estimated_amount
                            ?? 0;
                    @endphp
                    <tr class="h-24 border-b align-top hover:bg-gray-50">
                        <td class="py-4 pr-4">
                            <a href="{{ route('memos.show', $memo) }}"
                               class="font-semibold text-blue-700 hover:underline">
                                {{ $memo->memo_number }}
                            </a>
                            <div class="text-xs text-gray-500">
                                {{ $memo->created_at?->format('d M Y') }}
                            </div>
                        </td>
                        <td class="py-4 pr-4">
                            <div class="font-semibold text-gray-800">
                                {{ $memo->memo_type }}
                            </div>
                            <div class="text-xs text-gray-500">
                                {{ $memo->subject ?: 'No subject provided' }}
                            </div>
                            <div class="mt-1 text-xs font-semibold text-amber-700">
                                @if($memo->currentPendingApproval)
                                    Pending approval by {{ $memo->currentPendingApproval->role_required }}
                                @else
                                    {{ $memo->status }}
                                @endif
                            </div>
                            @if($pr)
                                <div class="mt-1 text-xs text-gray-500">
                                    PR: {{ $pr->pr_number }}
                                </div>
                            @else
                                <div class="mt-1 text-xs text-gray-500">
                                    No procurement required
                                </div>
                            @endif
                        </td>
                        <td class="py-4 pr-4">{{ $memo->requestingOfficer?->name ?? 'N/A' }}</td>
                        <td class="py-4 pr-4">{{ $memo->department?->name ?? 'N/A' }}</td>
                        <td class="py-4 pr-4">
                            {{ $pr ? ($order?->payeeName() ?? 'Not assigned') : 'Not applicable' }}
                        </td>
                        <td class="py-4 pr-4 font-semibold">
                            ZMW {{ number_format($amount, 2) }}
                        </td>
                        <td class="py-4 pr-4">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $paid ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                {{ $paid ? 'Paid' : $memo->status }}
                            </span>
                        </td>
                        <td class="py-4">
                            <div class="flex flex-wrap items-center gap-3">
                                <a href="{{ route('memos.show', $memo) }}"
                                   class="font-semibold text-blue-700 hover:underline">
                                    Open Memo
                                </a>
                                @if($memo->canBeDeletedBy(auth()->user()))
                                    <form action="{{ route('memos.destroy', $memo) }}"
                                          method="POST"
                                          onsubmit="return confirm('Delete this memo permanently? This action cannot be undone.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="font-semibold text-red-700 hover:underline">
                                            Delete
                                        </button>
                                    </form>
                                @endif
                                @if($pr && auth()->user()->canAccessPanel('purchase-requisitions'))
                                    <a href="{{ route('purchase-requisitions.show', $pr) }}"
                                       class="text-blue-700 hover:underline">
                                        View PR
                                    </a>
                                @endif
                                @if($pr && $paid)
                                    <a href="{{ route('dashboard.requisitions.documents', $pr) }}"
                                       class="font-semibold text-green-700 hover:underline">
                                        All Documents
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-8 text-center text-gray-500">
                            No requests match the selected filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-6">{{ $memos->links() }}</div>
</div>
</div>

@endsection
