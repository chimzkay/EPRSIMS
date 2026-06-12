@extends('layouts.app')

@section('content')
@php
    $requisition = $purchaseOrder->purchaseRequisition;
    $category = $requisition?->procurement_category;
    $isFuel = $category === 'Fuel Requisition';
    $isConsumable = in_array($category, [
        'Goods',
        'Meals and Refreshments',
        'Stationery',
    ], true);
    $grn = $purchaseOrder->grnNotes->sortByDesc('id')->first();
@endphp

<div class="mx-auto max-w-7xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold uppercase text-indigo-700">Stores Processing</p>
            <h1 class="text-3xl font-bold">{{ $purchaseOrder->po_number }}</h1>
            <p class="text-gray-600">
                {{ $purchaseOrder->supplier?->supplier_name ?: $purchaseOrder->supplier_name }}
                | {{ $category ?: 'Unclassified' }}
            </p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('stores.index') }}"
               class="rounded bg-gray-700 px-4 py-2 font-semibold text-white">Back</a>
            <a href="{{ route('memos.requisitions.purchase-order.print', $requisition->memo) }}"
               target="_blank"
               class="rounded bg-blue-700 px-4 py-2 font-semibold text-white">
                View Purchase Order
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="rounded bg-green-100 p-4 text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded bg-red-100 p-4 text-red-800">{{ $errors->first() }}</div>
    @endif

    <section class="rounded-xl bg-white p-6 shadow">
        <div class="grid gap-4 md:grid-cols-4">
            <div><span class="text-xs font-bold uppercase text-gray-500">Category</span><p>{{ $category }}</p></div>
            <div><span class="text-xs font-bold uppercase text-gray-500">Amount</span><p>ZMW {{ number_format($purchaseOrder->po_amount, 2) }}</p></div>
            <div><span class="text-xs font-bold uppercase text-gray-500">Status</span><p>{{ str($purchaseOrder->stores_status ?: 'pending')->replace('_', ' ')->title() }}</p></div>
            <div><span class="text-xs font-bold uppercase text-gray-500">Memo</span><p>{{ $requisition?->memo?->memo_number }}</p></div>
        </div>
        <div class="mt-5 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-100">
                    <tr><th class="p-3 text-left">Item</th><th class="p-3">Qty</th><th class="p-3">Unit</th><th class="p-3 text-right">Value</th></tr>
                </thead>
                <tbody class="divide-y">
                    @foreach($requisition->items as $item)
                        <tr>
                            <td class="p-3">{{ $item->item_description }}</td>
                            <td class="p-3 text-center">{{ number_format($item->quantity, 2) }}</td>
                            <td class="p-3 text-center">{{ $item->unit_of_measure }}</td>
                            <td class="p-3 text-right">ZMW {{ number_format($item->estimated_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if($isFuel)
        <section class="rounded-xl border border-amber-300 bg-amber-50 p-6">
            <h2 class="text-xl font-bold text-amber-950">Fuel Requisition</h2>
            <p class="mt-2 text-amber-900">
                Fuel must be issued through the Fuel Ledger with activity,
                vehicle details and the drawer's digital signature.
            </p>
            <a href="{{ route('fuel-ledger.index', ['po' => $purchaseOrder->id]) }}"
               class="mt-4 inline-block rounded bg-amber-700 px-5 py-2 font-semibold text-white">
                Process in Fuel Ledger
            </a>
        </section>
    @else
        @if(! $grn)
            <section class="rounded-xl bg-white p-6 shadow">
                <h2 class="text-xl font-bold">Raise Goods Received Note</h2>
                <p class="mt-1 text-sm text-gray-600">
                    Confirm the quantities physically received from the supplier.
                </p>
                <form method="POST" action="{{ route('stores.grn.store', $purchaseOrder) }}"
                      enctype="multipart/form-data"
                      class="mt-5 space-y-4">
                    @csrf
                    <div class="grid gap-4 md:grid-cols-2">
                        <label>
                            <span class="block text-sm font-semibold">Received Date</span>
                            <input type="date" name="received_date" value="{{ old('received_date', now()->toDateString()) }}"
                                   class="mt-1 w-full rounded border-gray-300" required>
                        </label>
                        <label>
                            <span class="block text-sm font-semibold">Remarks</span>
                            <input name="remarks" value="{{ old('remarks') }}"
                                   class="mt-1 w-full rounded border-gray-300">
                        </label>
                        <label>
                            <span class="block text-sm font-semibold">Supplier Delivery Note</span>
                            <input type="file" name="delivery_note"
                                   accept=".pdf,.jpg,.jpeg,.png"
                                   class="mt-1 w-full rounded border border-gray-300 bg-white p-2"
                                   required>
                            <span class="mt-1 block text-xs text-gray-500">
                                PDF, JPG or PNG, up to 10 MB.
                            </span>
                        </label>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-100">
                                <tr><th class="p-3 text-left">Item</th><th class="p-3">Ordered</th><th class="p-3">Received</th><th class="p-3">Condition</th></tr>
                            </thead>
                            <tbody>
                                @foreach($requisition->items as $item)
                                    <tr class="border-b">
                                        <td class="p-3">
                                            {{ $item->item_description }}
                                            <input type="hidden" name="items[{{ $loop->index }}][pr_item_id]" value="{{ $item->id }}">
                                        </td>
                                        <td class="p-3 text-center">{{ number_format($item->quantity, 2) }}</td>
                                        <td class="p-3">
                                            <input type="number" step="0.01" min="0.01"
                                                   max="{{ $item->quantity }}"
                                                   name="items[{{ $loop->index }}][quantity]"
                                                   value="{{ old('items.'.$loop->index.'.quantity', $item->quantity) }}"
                                                   class="w-28 rounded border-gray-300" required>
                                        </td>
                                        <td class="p-3">
                                            <input name="items[{{ $loop->index }}][condition]"
                                                   value="{{ old('items.'.$loop->index.'.condition', 'Good') }}"
                                                   class="w-full rounded border-gray-300" required>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button class="rounded bg-green-700 px-5 py-2 font-semibold text-white">
                        Raise GRN
                    </button>
                </form>
            </section>
        @endif

        @if($grn && ! $purchaseOrder->storeIssues->count())
            <section class="rounded-xl bg-white p-6 shadow" x-data="storesSignaturePad()">
                <h2 class="text-xl font-bold">Generate Goods Issue Note</h2>
                <p class="mt-1 text-sm text-gray-600">
                    The receiving department representative must sign against
                    the exact items collected.
                </p>
                <form method="POST" action="{{ route('stores.issue.store', $purchaseOrder) }}"
                      class="mt-5 space-y-4" @submit="capture">
                    @csrf
                    <div class="grid gap-4 md:grid-cols-2">
                        <label>
                            <span class="block text-sm font-semibold">Recipient Department</span>
                            <select name="department_id" class="mt-1 w-full rounded border-gray-300" required>
                                <option value="">Select department</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span class="block text-sm font-semibold">Employee (optional)</span>
                            <select name="issued_to_employee_id" class="mt-1 w-full rounded border-gray-300">
                                <option value="">Select employee</option>
                                @foreach($employees as $employee)
                                    <option value="{{ $employee->id }}">
                                        {{ $employee->first_name }} {{ $employee->last_name }}
                                        - {{ $employee->position }}
                                    </option>
                                @endforeach
                            </select>
                        </label>
                        <label>
                            <span class="block text-sm font-semibold">Recipient Name</span>
                            <input name="recipient_name" class="mt-1 w-full rounded border-gray-300" required>
                        </label>
                        <label>
                            <span class="block text-sm font-semibold">Issue Date</span>
                            <input type="date" name="date_issued" value="{{ now()->toDateString() }}"
                                   class="mt-1 w-full rounded border-gray-300" required>
                        </label>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-100">
                                <tr><th class="p-3 text-left">Received Item</th><th class="p-3">Available</th><th class="p-3">Issue Qty</th></tr>
                            </thead>
                            <tbody>
                                @foreach($grn->items as $item)
                                    <tr class="border-b">
                                        <td class="p-3">
                                            {{ $item->description }}
                                            <input type="hidden" name="items[{{ $loop->index }}][grn_item_id]" value="{{ $item->id }}">
                                        </td>
                                        <td class="p-3 text-center">{{ number_format($item->quantity, 2) }} {{ $item->unit }}</td>
                                        <td class="p-3 text-center">
                                            <input type="number" step="0.01" min="0.01" max="{{ $item->quantity }}"
                                                   name="items[{{ $loop->index }}][quantity_issued]"
                                                   value="{{ $item->quantity }}"
                                                   class="w-28 rounded border-gray-300" required>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <label class="block">
                        <span class="block text-sm font-semibold">Remarks</span>
                        <textarea name="remarks" rows="2" class="mt-1 w-full rounded border-gray-300"></textarea>
                    </label>
                    @include('stores.partials.signature-pad')
                    <button class="rounded bg-indigo-700 px-5 py-2 font-semibold text-white">
                        Generate Signed GIN
                    </button>
                </form>
            </section>
        @endif

        @if($attachments->isNotEmpty())
            <section class="rounded-xl bg-white p-6 shadow">
                <h2 class="text-xl font-bold">Stores Documents</h2>
                <div class="mt-4 space-y-2">
                    @foreach($attachments as $attachment)
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded border p-3">
                            <div>
                                <p class="font-semibold">
                                    {{ str($attachment->document_category)->replace('_', ' ')->title() }}
                                </p>
                                <p class="text-sm text-gray-500">{{ $attachment->file_name }}</p>
                            </div>
                            <a href="{{ route('attachments.view', $attachment) }}"
                               target="_blank"
                               class="rounded bg-slate-700 px-4 py-2 text-sm font-semibold text-white">
                                View Document
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="rounded-xl border border-blue-200 bg-blue-50 p-6">
            <h2 class="text-xl font-bold text-blue-950">Asset Intake</h2>
            <p class="mt-2 text-blue-900">
                If any delivered item is an asset, categorize and register each
                physical asset using its unique asset tag and serial number.
            </p>
            <a href="{{ route('asset-register.index', ['po' => $purchaseOrder->id]) }}"
               class="mt-4 inline-block rounded bg-blue-700 px-5 py-2 font-semibold text-white">
                Add Assets to Register
            </a>
            @if(
                $purchaseOrder->assets->isNotEmpty()
                && $purchaseOrder->stores_status !== 'completed'
            )
                <form method="POST"
                      action="{{ route('asset-register.complete', $purchaseOrder) }}"
                      class="mt-3"
                      onsubmit="return confirm('Confirm that every asset on this Purchase Order has been registered?')">
                    @csrf
                    <button class="rounded bg-emerald-700 px-5 py-2 font-semibold text-white">
                        Complete Asset Intake
                    </button>
                </form>
            @endif
        </section>
    @endif
</div>
@endsection

@push('scripts')
@include('stores.partials.signature-script')
@endpush
