@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="supplierForm(@js($banks))">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Suppliers</h1>
        <p class="text-sm text-gray-600">
            Procurement supplier master, banking details and compliance records.
        </p>
    </div>

    @if(session('success'))
        <div class="rounded bg-green-100 p-4 text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded bg-red-100 p-4 text-red-800">{{ $errors->first() }}</div>
    @endif
    @if(session('import_errors'))
        <div class="rounded bg-amber-100 p-4 text-amber-900">
            <strong>Some rows were skipped:</strong>
            <ul class="mt-2 list-disc pl-5 text-sm">
                @foreach(array_slice(session('import_errors'), 0, 20) as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid gap-6 xl:grid-cols-2">
        <form method="POST" action="{{ route('suppliers.store') }}"
              class="rounded-xl bg-gray-50 p-6 shadow">
            @csrf
            <h2 class="mb-4 text-lg font-bold">Add Single Supplier</h2>
            @include('suppliers.partials.form', ['supplier' => null])
            <button class="mt-5 rounded bg-blue-700 px-5 py-2 font-semibold text-white">
                Add Supplier
            </button>
        </form>

        <div class="rounded-xl bg-gray-50 p-6 shadow">
            <h2 class="text-lg font-bold">Bulk Suppliers</h2>
            <p class="mt-1 text-sm text-gray-600">
                Download the CSV template, complete it, then upload it here.
            </p>
            <a href="{{ route('suppliers.template') }}"
               class="mt-4 inline-block rounded bg-indigo-700 px-4 py-2 font-semibold text-white">
                Download CSV Template
            </a>
            <form method="POST" action="{{ route('suppliers.bulk.store') }}"
                  enctype="multipart/form-data" class="mt-5">
                @csrf
                <input type="file" name="suppliers_file" accept=".csv,text/csv"
                       class="block w-full rounded border bg-white p-3" required>
                <button class="mt-4 rounded bg-blue-700 px-5 py-2 font-semibold text-white">
                    Import Suppliers
                </button>
            </form>
        </div>
    </div>

    <form method="GET" class="flex flex-wrap gap-3 rounded-xl bg-gray-50 p-4 shadow">
        <input name="search" value="{{ request('search') }}"
               placeholder="Search name, TPIN, PACRA, ZPPA, contact"
               class="min-w-72 flex-1 rounded border-gray-300">
        <select name="category_id" class="rounded border-gray-300">
            <option value="">All categories</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>
                    {{ $category->name }}
                </option>
            @endforeach
        </select>
        <select name="status" class="rounded border-gray-300">
            <option value="">All statuses</option>
            <option value="Active" @selected(request('status') === 'Active')>Active</option>
            <option value="Blacklisted" @selected(request('status') === 'Blacklisted')>Blacklisted</option>
        </select>
        <button class="rounded bg-blue-700 px-5 py-2 text-white">Filter</button>
    </form>

    <div class="overflow-hidden rounded-xl bg-white shadow">
        <div class="border-b px-5 py-4 font-bold">
            Supplier Table ({{ $suppliers->total() }})
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-3 text-left">Supplier</th>
                        <th class="p-3 text-left">Registrations</th>
                        <th class="p-3 text-left">Category</th>
                        <th class="p-3 text-left">Contact</th>
                        <th class="p-3 text-left">Bank Account</th>
                        <th class="p-3 text-left">Status / Expiry</th>
                        <th class="p-3 text-left">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $supplier)
                        <tr class="border-t align-top">
                            <td class="p-3">
                                <strong>{{ $supplier->supplier_name }}</strong>
                                <div class="text-xs text-gray-500">{{ $supplier->physical_address }}</div>
                            </td>
                            <td class="p-3 text-xs">
                                <div>TPIN: {{ $supplier->tpin ?: '-' }}</div>
                                <div>PACRA: {{ $supplier->pacra_number ?: '-' }}</div>
                                <div>ZPPA: {{ $supplier->zppa_registration_number ?: '-' }}</div>
                            </td>
                            <td class="p-3">
                                {{ $supplier->category?->name ?: '-' }}
                                <div class="text-xs text-gray-500">{{ $supplier->subcategory }}</div>
                            </td>
                            <td class="p-3 text-xs">
                                <div>{{ $supplier->contact_person ?: '-' }}</div>
                                <div>{{ $supplier->phone ?: '-' }}</div>
                                <div>{{ $supplier->email ?: '-' }}</div>
                            </td>
                            <td class="p-3 text-xs">
                                <div>{{ $supplier->bank_name ?: '-' }}</div>
                                <div>{{ $supplier->bank_account_number ?: '-' }}</div>
                            </td>
                            <td class="p-3">
                                <span class="rounded px-2 py-1 text-xs font-semibold {{ $supplier->status === 'Active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $supplier->status }}
                                </span>
                                <div class="mt-1 text-xs">{{ $supplier->expiry_date?->format('d M Y') ?: 'No expiry' }}</div>
                            </td>
                            <td class="p-3">
                                <a href="{{ route('suppliers.show', $supplier) }}"
                                   class="font-semibold text-blue-700 hover:underline">
                                    Details & Compliance
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="p-8 text-center text-gray-500">No suppliers found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $suppliers->links() }}</div>
    </div>
</div>

<script>
function supplierForm(banks) {
    return {
        banks,
        bankId: '',
        branchId: '',
        get branches() {
            return this.banks.find(
                bank => String(bank.id) === String(this.bankId)
            )?.branches || [];
        }
    };
}
</script>
@endsection
