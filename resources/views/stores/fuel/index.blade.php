@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-6" x-data="storesSignaturePad()">
    <div>
        <p class="text-sm font-semibold uppercase text-amber-700">Stores Officer Module</p>
        <h1 class="text-3xl font-bold">Fuel Ledger</h1>
        <p class="mt-1 text-gray-600">
            Issue fuel against a paid Purchase Order, activity and vehicle,
            with the drawer's digital signature.
        </p>
    </div>

    @if(session('success'))
        <div class="rounded bg-green-100 p-4 text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded bg-red-100 p-4 text-red-800">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('fuel-ledger.store') }}"
          enctype="multipart/form-data"
          class="grid gap-4 rounded-xl border border-amber-200 bg-amber-50 p-6 md:grid-cols-2"
          @submit="capture">
        @csrf
        <h2 class="text-xl font-bold md:col-span-2">Record Fuel Issue</h2>
        <label>
            <span class="block text-sm font-semibold">Fuel Purchase Order</span>
            <select name="po_id" class="mt-1 w-full rounded border-gray-300" required>
                <option value="">Select paid fuel PO</option>
                @foreach($purchaseOrders as $order)
                    <option value="{{ $order->id }}" @selected((string) old('po_id', request('po')) === (string) $order->id)>
                        {{ $order->po_number }} - {{ $order->supplier_name }}
                    </option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="block text-sm font-semibold">Issue Date</span>
            <input type="date" name="issue_date" value="{{ old('issue_date', now()->toDateString()) }}"
                   class="mt-1 w-full rounded border-gray-300" required>
        </label>
        <label class="md:col-span-2">
            <span class="block text-sm font-semibold">Assigned Activity</span>
            <input name="activity" value="{{ old('activity') }}"
                   placeholder="Inspection, refuse collection, field monitoring..."
                   class="mt-1 w-full rounded border-gray-300" required>
        </label>
        <label>
            <span class="block text-sm font-semibold">Council Vehicle (optional)</span>
            <select name="vehicle_id" class="mt-1 w-full rounded border-gray-300">
                <option value="">External / manually entered vehicle</option>
                @foreach($vehicles as $vehicle)
                    <option value="{{ $vehicle->id }}">
                        {{ $vehicle->registration_number }} - {{ $vehicle->description }}
                    </option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="block text-sm font-semibold">Vehicle Registration</span>
            <input name="vehicle_registration" value="{{ old('vehicle_registration') }}"
                   class="mt-1 w-full rounded border-gray-300" required>
        </label>
        <label>
            <span class="block text-sm font-semibold">Vehicle Details</span>
            <input name="vehicle_details" value="{{ old('vehicle_details') }}"
                   placeholder="Make, model, department or driver"
                   class="mt-1 w-full rounded border-gray-300">
        </label>
        <label>
            <span class="block text-sm font-semibold">Fuel Type</span>
            <input name="fuel_type" value="{{ old('fuel_type', 'Diesel') }}"
                   class="mt-1 w-full rounded border-gray-300" required>
        </label>
        <label>
            <span class="block text-sm font-semibold">Quantity</span>
            <input type="number" step="0.01" min="0.01" name="quantity"
                   value="{{ old('quantity') }}" class="mt-1 w-full rounded border-gray-300" required>
        </label>
        <label>
            <span class="block text-sm font-semibold">Unit</span>
            <input name="unit" value="{{ old('unit', 'Litres') }}"
                   class="mt-1 w-full rounded border-gray-300" required>
        </label>
        <label>
            <span class="block text-sm font-semibold">Drawer Employee (optional)</span>
            <select name="drawer_employee_id" class="mt-1 w-full rounded border-gray-300">
                <option value="">Select employee</option>
                @foreach($employees as $employee)
                    <option value="{{ $employee->id }}">
                        {{ $employee->first_name }} {{ $employee->last_name }} - {{ $employee->position }}
                    </option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="block text-sm font-semibold">Drawer Name</span>
            <input name="drawer_name" value="{{ old('drawer_name') }}"
                   class="mt-1 w-full rounded border-gray-300" required>
        </label>
        <label class="md:col-span-2">
            <span class="block text-sm font-semibold">Remarks</span>
            <textarea name="remarks" rows="2" class="mt-1 w-full rounded border-gray-300">{{ old('remarks') }}</textarea>
        </label>
        <label class="md:col-span-2">
            <span class="block text-sm font-semibold">Fuel Receipt</span>
            <input type="file" name="fuel_receipt"
                   accept=".pdf,.jpg,.jpeg,.png"
                   class="mt-1 w-full rounded border border-gray-300 bg-white p-2"
                   required>
            <span class="mt-1 block text-xs text-gray-600">
                Upload the supplier or filling-station receipt (PDF, JPG or PNG, up to 10 MB).
            </span>
        </label>
        <div class="md:col-span-2">@include('stores.partials.signature-pad')</div>
        <div class="md:col-span-2">
            <button class="rounded bg-amber-700 px-5 py-2 font-semibold text-white">
                Save Signed Fuel Issue
            </button>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-100">
                <tr><th class="p-3">Ledger No.</th><th class="p-3">Date</th><th class="p-3">Activity</th><th class="p-3">Vehicle</th><th class="p-3">Drawer</th><th class="p-3">Fuel</th><th class="p-3">Receipt</th><th class="p-3">Signature</th></tr>
            </thead>
            <tbody class="divide-y">
                @forelse($entries as $entry)
                    <tr>
                        <td class="p-3 font-semibold">{{ $entry->ledger_number }}</td>
                        <td class="p-3">{{ $entry->issue_date?->format('d M Y') }}</td>
                        <td class="p-3">{{ $entry->activity }}</td>
                        <td class="p-3">{{ $entry->vehicle_registration }}<br><span class="text-xs text-gray-500">{{ $entry->vehicle_details }}</span></td>
                        <td class="p-3">{{ $entry->drawer_name }}</td>
                        <td class="p-3">{{ number_format($entry->quantity, 2) }} {{ $entry->unit }} {{ $entry->fuel_type }}</td>
                        <td class="p-3">
                            @if($receipt = $fuelReceipts->get($entry->po_id))
                                <a href="{{ route('attachments.view', $receipt) }}"
                                   target="_blank"
                                   class="font-semibold text-blue-700 underline">
                                    View
                                </a>
                            @else
                                <span class="text-gray-400">None</span>
                            @endif
                        </td>
                        <td class="p-3"><img src="{{ $entry->signature_data }}" class="h-10 w-28 object-contain object-left" alt="Drawer signature"></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="p-8 text-center text-gray-500">No fuel issues recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $entries->links() }}
</div>
@endsection

@push('scripts')
@include('stores.partials.signature-script')
@endpush
