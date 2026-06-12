@extends('layouts.app')

@section('content')
@php
    $memo = $purchaseRequisition->memo;
@endphp

<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Completed Transaction Documents</h1>
        <p class="text-sm text-gray-500">
            {{ $purchaseRequisition->pr_number }} · Complete procurement record
        </p>
    </div>
    <a href="{{ route('dashboard') }}"
       class="rounded bg-gray-700 px-4 py-2 text-white">
        Back to Dashboard
    </a>
</div>

<div class="space-y-6">
    <section class="rounded-lg bg-white p-6 shadow">
        <h2 class="mb-4 text-xl font-bold">1. Memo</h2>
        @if($memo)
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div><strong>Number:</strong> {{ $memo->memo_number }}</div>
                <div><strong>Type:</strong> {{ $memo->memo_type }}</div>
                <div><strong>Status:</strong> {{ $memo->status }}</div>
            </div>
            <a href="{{ route('memos.show', $memo) }}"
               class="mt-4 inline-block font-semibold text-blue-700 hover:underline">
                Open Memo
            </a>
            @include('dashboard.partials.attachments', ['attachments' => $memo->attachments])
        @else
            <p class="text-gray-500">No memo is linked to this requisition.</p>
        @endif
    </section>

    <section class="rounded-lg bg-white p-6 shadow">
        <h2 class="mb-4 text-xl font-bold">2. Purchase Requisition</h2>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div><strong>Number:</strong> {{ $purchaseRequisition->pr_number }}</div>
            <div><strong>Status:</strong> {{ $purchaseRequisition->status }}</div>
            <div><strong>Amount:</strong> ZMW {{ number_format($purchaseRequisition->total_estimated_amount, 2) }}</div>
        </div>
        @if(auth()->user()->canAccessPanel('purchase-requisitions'))
            <a href="{{ route('purchase-requisitions.show', $purchaseRequisition) }}"
               class="mt-4 inline-block font-semibold text-blue-700 hover:underline">
                Open Purchase Requisition
            </a>
        @endif
        @include('dashboard.partials.attachments', ['attachments' => $purchaseRequisition->attachments])
    </section>

    @forelse($purchaseRequisition->purchaseOrders as $order)
        <section class="rounded-lg bg-white p-6 shadow">
            <h2 class="mb-4 text-xl font-bold">
                3. Purchase Order {{ $order->po_number }}
            </h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div><strong>Payee:</strong> {{ $order->payeeName() }}</div>
                <div><strong>Status:</strong> {{ $order->status }}</div>
                <div><strong>Amount:</strong> ZMW {{ number_format($order->po_amount, 2) }}</div>
            </div>
            @include('dashboard.partials.attachments', ['attachments' => $order->attachments])

            <div class="mt-6 space-y-4">
                @forelse($order->grnNotes as $grn)
                    <div class="rounded border border-gray-200 p-4">
                        <h3 class="font-bold">GRN {{ $grn->grn_number ?? '#' . $grn->id }}</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Received {{ $grn->received_date?->format('d M Y') ?? 'date not recorded' }}
                            · {{ $grn->items->count() }} item(s)
                        </p>
                        @include('dashboard.partials.attachments', ['attachments' => $grn->attachments])
                    </div>
                @empty
                    <p class="text-gray-500">No GRN has been linked to this purchase order.</p>
                @endforelse
            </div>
        </section>
    @empty
        <section class="rounded-lg bg-white p-6 text-gray-500 shadow">
            No purchase order is linked to this requisition.
        </section>
    @endforelse
</div>
@endsection
