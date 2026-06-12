@extends('layouts.app')

@section('content')
@php
    $memo = $purchaseRequisition->memo;
    $isRequestingOfficer =
        $purchaseRequisition->requesting_officer_id === auth()->id();
@endphp

<div class="mx-auto max-w-6xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-wide text-indigo-700">
                Purchase Requisition
            </p>
            <h1 class="text-2xl font-bold text-gray-900">
                {{ $purchaseRequisition->pr_number }}
            </h1>
            <p class="text-sm text-gray-600">
                Memo {{ $memo?->memo_number }} · {{ $purchaseRequisition->procurement_type }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('memos.show', $memo) }}"
               class="rounded bg-blue-700 px-4 py-2 font-semibold text-white">
                {{ $isRequestingOfficer ? 'Back to Memo' : 'Back to Memo Approval' }}
            </a>
            <a href="{{ route('memos.requisitions.print', $memo) }}"
               target="_blank"
               class="rounded bg-gray-700 px-4 py-2 text-white">
                View / Print
            </a>
            <a href="{{ route('memos.requisitions.download', $memo) }}"
               class="rounded bg-green-700 px-4 py-2 text-white">
                Download PDF
            </a>
        </div>
    </div>

    @if(! $isRequestingOfficer && $memo?->status !== 'Draft')
        <div class="rounded border border-blue-200 bg-blue-50 p-4 text-blue-900">
            Review the requisition details, then select
            <strong>Back to Memo Approval</strong> to sign and approve the
            workflow stage. Procurement routing is HOD, Director Finance,
            Council Secretary, then Chief Procurement Officer.
        </div>
    @endif

    @if(session('success'))
        <div class="rounded border border-green-200 bg-green-50 p-4 text-green-800">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="rounded border border-red-200 bg-red-50 p-4 text-red-800">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="rounded-xl bg-white p-6 shadow">
        <div class="grid gap-4 md:grid-cols-4">
            <div>
                <span class="text-xs font-semibold uppercase text-gray-500">Department</span>
                <p class="font-medium">{{ $purchaseRequisition->department?->name ?: 'N/A' }}</p>
            </div>
            <div>
                <span class="text-xs font-semibold uppercase text-gray-500">Requested By</span>
                <p class="font-medium">{{ $purchaseRequisition->user?->name ?: 'N/A' }}</p>
            </div>
            <div>
                <span class="text-xs font-semibold uppercase text-gray-500">Status</span>
                <p class="font-medium capitalize">{{ $purchaseRequisition->status }}</p>
            </div>
            <div>
                <span class="text-xs font-semibold uppercase text-gray-500">Estimated Total</span>
                <p class="font-bold text-indigo-800">
                    ZMW {{ number_format($purchaseRequisition->total_estimated_amount, 2) }}
                </p>
            </div>
        </div>
        <div class="mt-4 border-t pt-4">
            <span class="text-xs font-semibold uppercase text-gray-500">Purpose / Justification</span>
            <p class="mt-1 text-gray-700">{{ $purchaseRequisition->justification }}</p>
        </div>
    </section>

    <section class="rounded-xl border border-purple-200 bg-purple-50 p-6 shadow">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-purple-950">
                    Procurement Classification
                </h2>
                <p class="text-sm text-purple-800">
                    e-GP is mandatory unless a ZPPA Circular No. 37 of 2025
                    exception applies.
                </p>
            </div>
            @if($purchaseRequisition->egp_status)
                <span class="rounded-full bg-white px-3 py-1 text-sm font-semibold text-purple-900">
                    {{ $purchaseRequisition->egp_status }}
                </span>
            @endif
        </div>

        @if(
            $purchaseRequisition->procurement_category
            && $purchaseRequisition->procurement_method
        )
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <div>
                    <span class="text-xs font-semibold uppercase text-gray-600">Category</span>
                    <p class="font-medium">{{ $purchaseRequisition->procurement_category }}</p>
                </div>
                <div>
                    <span class="text-xs font-semibold uppercase text-gray-600">Method</span>
                    <p class="font-medium">{{ $purchaseRequisition->procurement_method }}</p>
                </div>
                <div>
                    <span class="text-xs font-semibold uppercase text-gray-600">Classified By</span>
                    <p class="font-medium">{{ $purchaseRequisition->classifier?->name ?: 'Procurement Office' }}</p>
                </div>
            </div>
            <p class="mt-3 text-sm text-gray-700">
                {{ $purchaseRequisition->procurement_decision_notes }}
            </p>
        @else
            <div class="mt-4 rounded border border-amber-300 bg-amber-50 p-4 text-amber-900">
                <p class="font-semibold">Procurement classification is incomplete.</p>
                <p class="mt-1 text-sm">
                    Select the category, system route and procurement method
                    below before signing and submitting the Purchase Order.
                </p>
            </div>
        @endif

        @if($canClassify)
            <form method="POST"
                  action="{{ route('memos.requisitions.classify', $memo) }}"
                  class="mt-5 grid gap-4 border-t border-purple-200 pt-5 md:grid-cols-2">
                @csrf
                <label>
                    <span class="mb-1 block text-sm font-medium">Category</span>
                    <select name="procurement_category"
                            class="w-full rounded border-gray-300" required>
                        <option value="">Select category</option>
                        @foreach(config('ewams.modules.procurement.categories', []) as $category)
                            <option value="{{ $category }}" @selected(old('procurement_category', $purchaseRequisition->procurement_category) === $category)>
                                {{ $category }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <label>
                    <span class="mb-1 block text-sm font-medium">System Route</span>
                    <select name="procurement_route"
                            class="w-full rounded border-gray-300" required>
                        <option value="egp">Use e-GP (mandatory default)</option>
                        <option value="outside_egp">Outside e-GP under Circular No. 37 of 2025</option>
                    </select>
                </label>
                <label class="md:col-span-2">
                    <span class="mb-1 block text-sm font-medium">Procurement Method / Exception</span>
                    <select name="procurement_method"
                            class="w-full rounded border-gray-300" required>
                        <option value="e-GP Procurement">e-GP Procurement</option>
                        <option value="Expression of Interest - first stage only">Expression of Interest - first stage only</option>
                        <option value="Simplified Selection">Simplified Selection</option>
                        <option value="Electronic Reverse Auction">Electronic Reverse Auction</option>
                        <option value="Force Account">Force Account</option>
                        <option value="Community Participation">Community Participation</option>
                        <option value="Government-to-Government">Government-to-Government</option>
                        <option value="Limited Bidding/Selection - urgency">Limited Bidding/Selection - urgency</option>
                        <option value="Purchase from another Procuring Entity">Purchase from another Procuring Entity</option>
                        <option value="Unique Requirement under ZPPA Circular No. 37 of 2025">Unique Requirement under Circular No. 37 of 2025</option>
                    </select>
                </label>
                <label class="md:col-span-2">
                    <span class="mb-1 block text-sm font-medium">Decision Notes / Circular Justification</span>
                    <textarea name="procurement_decision_notes" rows="3"
                              class="w-full rounded border-gray-300"
                              required>{{ old('procurement_decision_notes', $purchaseRequisition->procurement_decision_notes) }}</textarea>
                </label>
                <div class="md:col-span-2">
                    <button class="rounded bg-purple-700 px-5 py-2 font-semibold text-white">
                        Save Procurement Classification
                    </button>
                </div>
            </form>

            @if(
                $purchaseRequisition->egp_required
                && $purchaseRequisition->egp_status === 'Awaiting e-GP Evaluation'
            )
                <form method="POST"
                      action="{{ route('memos.requisitions.egp-complete', $memo) }}"
                      class="mt-4"
                      onsubmit="return confirm('Confirm that the e-GP evaluation is complete?')">
                    @csrf
                    <button class="rounded bg-green-700 px-5 py-2 font-semibold text-white">
                        Mark e-GP Evaluation Complete
                    </button>
                </form>
            @endif
        @endif
    </section>

    @if($canEdit)
        <form method="POST"
              action="{{ route('memos.requisitions.items.store', $memo) }}"
              autocomplete="off"
              class="rounded-xl bg-gray-50 p-6 shadow">
            @csrf
            <h2 class="mb-4 text-lg font-bold">Add Requisition Item</h2>

            <div class="grid gap-4 md:grid-cols-2">
                <label class="md:col-span-2">
                    <span class="mb-1 block text-sm font-medium">Item / Service / Work Description</span>
                    <input name="item_description" value="{{ old('item_description') }}"
                           class="w-full rounded border-gray-300" required>
                </label>
                <label class="md:col-span-2">
                    <span class="mb-1 block text-sm font-medium">Detailed Specification</span>
                    <textarea name="specification" rows="3"
                              class="w-full rounded border-gray-300">{{ old('specification') }}</textarea>
                </label>
                <label>
                    <span class="mb-1 block text-sm font-medium">Quantity</span>
                    <input type="number" step="0.01" min="0.01" name="quantity"
                           value="{{ old('quantity') }}"
                           class="w-full rounded border-gray-300" required>
                </label>
                <label>
                    <span class="mb-1 block text-sm font-medium">Unit of Measure</span>
                    <input name="unit_of_measure" value="{{ old('unit_of_measure') }}"
                           placeholder="Each, Box, Lot, Month"
                           class="w-full rounded border-gray-300" required>
                </label>
                <label>
                    <span class="mb-1 block text-sm font-medium">Estimated Unit Price (ZMW)</span>
                    <input type="number" step="0.01" min="0" name="estimated_unit_price"
                           value="{{ old('estimated_unit_price') }}"
                           class="w-full rounded border-gray-300" required>
                </label>
                <label>
                    <span class="mb-1 block text-sm font-medium">Remarks</span>
                    <input name="remarks" value="{{ old('remarks') }}"
                           class="w-full rounded border-gray-300">
                </label>
            </div>

            <button type="submit"
                    class="mt-4 rounded bg-blue-700 px-5 py-2 font-semibold text-white">
                Add Item
            </button>
        </form>
    @endif

    <section class="overflow-hidden rounded-xl bg-white shadow">
        <div class="border-b px-6 py-4">
            <h2 class="text-lg font-bold">Requisition Items</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-100 text-gray-700">
                    <tr>
                        <th class="p-3">No.</th>
                        <th class="p-3">Description / Specification</th>
                        <th class="p-3">Qty</th>
                        <th class="p-3">Unit</th>
                        <th class="p-3 text-right">Unit Price</th>
                        <th class="p-3 text-right">Total</th>
                        @if($canEdit)<th class="p-3">Action</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchaseRequisition->items as $item)
                        <tr class="border-t align-top">
                            <td class="p-3">{{ $loop->iteration }}</td>
                            <td class="p-3">
                                <p class="font-medium">{{ $item->item_description }}</p>
                                @if($item->specification)
                                    <p class="mt-1 text-xs text-gray-600">{{ $item->specification }}</p>
                                @endif
                                @if($item->remarks)
                                    <p class="mt-1 text-xs italic text-gray-500">{{ $item->remarks }}</p>
                                @endif
                            </td>
                            <td class="p-3">{{ number_format($item->quantity, 2) }}</td>
                            <td class="p-3">{{ $item->unit_of_measure }}</td>
                            <td class="p-3 text-right">{{ number_format($item->estimated_unit_price, 2) }}</td>
                            <td class="p-3 text-right font-semibold">{{ number_format($item->estimated_total, 2) }}</td>
                            @if($canEdit)
                                <td class="p-3">
                                    <form method="POST"
                                          action="{{ route('memos.requisitions.items.destroy', [$memo, $item]) }}"
                                          onsubmit="return confirm('Remove this requisition item?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-red-700 hover:underline">Delete</button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canEdit ? 7 : 6 }}"
                                class="p-6 text-center text-gray-500">
                                No requisition items have been added.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot class="border-t-2 bg-gray-50">
                    <tr>
                        <th colspan="5" class="p-3 text-right">Grand Total</th>
                        <th class="p-3 text-right">
                            ZMW {{ number_format($purchaseRequisition->total_estimated_amount, 2) }}
                        </th>
                        @if($canEdit)<th></th>@endif
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <section class="rounded-xl bg-white p-6 shadow">
        <h2 class="text-lg font-bold">Purchase Order Preparation</h2>
        <p class="text-sm text-gray-600">
            Prepared by the Chief Procurement Officer, Acting Chief Procurement
            Officer, or an assigned Procurement Officer after evaluation.
        </p>

        @if($purchaseRequisition->latestPurchaseOrder)
            <div class="mt-4 grid gap-4 rounded border border-green-200 bg-green-50 p-4 md:grid-cols-4">
                <div>
                    <span class="text-xs font-semibold uppercase text-gray-600">PO Number</span>
                    <p class="font-medium">{{ $purchaseRequisition->latestPurchaseOrder->po_number }}</p>
                </div>
                <div>
                    <span class="text-xs font-semibold uppercase text-gray-600">Supplier</span>
                    <p class="font-medium">{{ $purchaseRequisition->latestPurchaseOrder->supplier_name }}</p>
                </div>
                <div>
                    <span class="text-xs font-semibold uppercase text-gray-600">Amount</span>
                    <p class="font-medium">ZMW {{ number_format($purchaseRequisition->latestPurchaseOrder->po_amount, 2) }}</p>
                </div>
                <div>
                    <span class="text-xs font-semibold uppercase text-gray-600">Prepared By</span>
                    <p class="font-medium">{{ $purchaseRequisition->latestPurchaseOrder->preparedBy?->name ?: 'Procurement Office' }}</p>
                </div>
            </div>
            @if(
                $purchaseRequisition->latestPurchaseOrder->status === 'draft'
                && (
                    empty($purchaseRequisition->procurement_category)
                    || empty($purchaseRequisition->procurement_method)
                    || (
                        $purchaseRequisition->egp_required
                        && $purchaseRequisition->egp_status !== 'Evaluation Completed'
                    )
                )
            )
                <p class="mt-3 rounded border border-amber-300 bg-amber-50 p-3 text-sm font-semibold text-amber-900">
                    Complete the Procurement Classification section
                    @if(
                        $purchaseRequisition->egp_required
                        && $purchaseRequisition->egp_status !== 'Evaluation Completed'
                    )
                        and record completion of the e-GP evaluation
                    @endif
                    before signing and submitting this Purchase Order to Audit.
                </p>
            @elseif($purchaseRequisition->latestPurchaseOrder->status !== 'draft')
                <p class="mt-3 rounded bg-blue-50 p-3 text-sm font-semibold text-blue-800">
                    Purchase Order status:
                    {{ str($purchaseRequisition->latestPurchaseOrder->status)->replace('_', ' ')->title() }}
                </p>
            @endif
        @endif

        @if($canProcessProcurement)
            <form method="POST"
                  id="purchase-order-form"
                  action="{{ route('memos.requisitions.purchase-order.store', $memo) }}"
                  class="mt-4 grid gap-4 border-t pt-4 md:grid-cols-2">
                @csrf
                <label>
                    <span class="mb-1 block text-sm font-medium">Selected Supplier</span>
                    <select name="supplier_id"
                            class="w-full rounded border-gray-300" required>
                        <option value="">Select active supplier</option>
                        @foreach($suppliers as $supplier)
                            <option value="{{ $supplier->id }}"
                                    @selected((string) old('supplier_id', $purchaseRequisition->latestPurchaseOrder?->supplier_id) === (string) $supplier->id)>
                                {{ $supplier->supplier_name }}
                                {{ $supplier->bank_account_number ? ' - A/C '.$supplier->bank_account_number : '' }}
                            </option>
                        @endforeach
                    </select>
                    <a href="{{ route('suppliers.index') }}"
                       class="mt-1 inline-block text-xs font-semibold text-blue-700">
                        Supplier not listed? Add supplier
                    </a>
                </label>
                <label>
                    <span class="mb-1 block text-sm font-medium">Purchase Order Amount</span>
                    <input type="number" min="0.01" step="0.01"
                           name="po_amount"
                           value="{{ old('po_amount', $purchaseRequisition->latestPurchaseOrder?->po_amount) }}"
                           class="w-full rounded border-gray-300" required>
                </label>
                <label class="md:col-span-2">
                    <span class="mb-1 block text-sm font-medium">Preparation Notes</span>
                    <textarea name="preparation_notes" rows="3"
                              class="w-full rounded border-gray-300">{{ old('preparation_notes', $purchaseRequisition->latestPurchaseOrder?->preparation_notes) }}</textarea>
                </label>
            </form>

            <div class="mt-4 flex flex-wrap items-center gap-3 border-t pt-4">
                <button type="submit" form="purchase-order-form"
                        class="rounded bg-green-700 px-5 py-2 font-semibold text-white">
                    {{ $purchaseRequisition->latestPurchaseOrder ? 'Update Purchase Order' : 'Create Purchase Order' }}
                </button>

                @if($purchaseRequisition->latestPurchaseOrder)
                    <a href="{{ route('memos.requisitions.purchase-order.print', $memo) }}"
                       target="_blank"
                       class="rounded bg-blue-700 px-5 py-2 font-semibold text-white">
                        View / Print Purchase Order
                    </a>
                    <a href="{{ route('memos.requisitions.purchase-order.download', $memo) }}"
                       class="rounded bg-slate-700 px-5 py-2 font-semibold text-white">
                        Download Purchase Order
                    </a>

                    @if($canSubmitPurchaseOrderToAudit)
                        <form method="POST"
                              action="{{ route('memos.approve', $memo) }}"
                              onsubmit="return confirm('Digitally sign this Purchase Order and submit it to Council Internal Audit for pre-audit?')">
                            @csrf
                            <input type="hidden" name="signature_type" value="system">
                            <input type="hidden" name="comment"
                                   value="Purchase Order prepared and submitted to Council Internal Audit for pre-audit.">
                            <button type="submit"
                                    class="rounded bg-amber-700 px-5 py-2 font-semibold text-white hover:bg-amber-800">
                                Sign and Submit to Council Audit
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        @endif
    </section>

    <section class="rounded-xl bg-white p-6 shadow">
        <h2 class="text-lg font-bold">Procurement Documents</h2>
        <p class="text-sm text-gray-600">
            Quotations, invoices, contracts, evaluation reports and e-GP records.
        </p>

        @if($canProcessProcurement)
            <form method="POST"
                  action="{{ route('memos.requisitions.documents.store', $memo) }}"
                  enctype="multipart/form-data"
                  class="mt-4 flex flex-wrap gap-3">
                @csrf
                <select name="document_category"
                        class="rounded border-gray-300" required>
                    <option value="">Select document type</option>
                    <option value="quotation">Quotation</option>
                    <option value="invoice">Invoice</option>
                    <option value="contract">Contract</option>
                    <option value="evaluation_report">Evaluation Report</option>
                    <option value="egp_record">e-GP Record</option>
                    <option value="other_procurement_document">Other Procurement Document</option>
                </select>
                <input type="file" name="attachment"
                       class="rounded border border-gray-300 p-2" required>
                <button class="rounded bg-blue-700 px-4 py-2 font-semibold text-white">
                    Upload Document
                </button>
            </form>
        @endif

        <div class="mt-4 space-y-2">
            @forelse($purchaseRequisition->attachments as $attachment)
                <div class="flex flex-wrap items-center justify-between rounded border p-3">
                    <div>
                        <p class="font-medium">{{ $attachment->file_name }}</p>
                        <p class="text-xs uppercase text-gray-500">
                            {{ str_replace('_', ' ', $attachment->document_category) }}
                        </p>
                    </div>
                    <div class="flex gap-3 text-sm">
                        <a href="{{ route('attachments.view', $attachment) }}"
                           target="_blank" class="text-blue-700 hover:underline">View</a>
                        <a href="{{ route('attachments.download', $attachment) }}"
                           class="text-green-700 hover:underline">Download</a>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-500">No procurement documents uploaded.</p>
            @endforelse
        </div>
    </section>

    @if($canEdit)
        <form method="POST"
              action="{{ route('memos.requisitions.submit', $memo) }}"
              onsubmit="return confirm('Submit this purchase requisition and memo for HOD approval?')"
              class="flex justify-end">
            @csrf
            <button type="submit"
                    @disabled($purchaseRequisition->items->isEmpty())
                    class="rounded bg-indigo-700 px-6 py-3 font-semibold text-white disabled:cursor-not-allowed disabled:bg-gray-400">
                Submit Memo for Approval
            </button>
        </form>
    @endif
</div>
@endsection
