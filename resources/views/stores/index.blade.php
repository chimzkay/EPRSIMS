@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-6">
    <div>
        <p class="text-sm font-semibold uppercase tracking-wide text-indigo-700">
            Stores Officer Module
        </p>
        <h1 class="text-3xl font-bold text-gray-900">Incoming Paid Purchase Orders</h1>
        <p class="mt-1 text-gray-600">
            Goods, meals and refreshments, stationery, assets and fuel forwarded
            after final payment processing by Director Finance.
        </p>
    </div>

    @if(session('success'))
        <div class="rounded bg-green-100 p-4 text-green-800">{{ session('success') }}</div>
    @endif

    <div class="overflow-hidden rounded-xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-100 text-slate-700">
                <tr>
                    <th class="p-3">PO Number</th>
                    <th class="p-3">Supplier</th>
                    <th class="p-3">Category</th>
                    <th class="p-3">Amount</th>
                    <th class="p-3">Forwarded</th>
                    <th class="p-3">Stores Status</th>
                    <th class="p-3">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($orders as $order)
                    <tr>
                        <td class="p-3 font-semibold">{{ $order->po_number }}</td>
                        <td class="p-3">{{ $order->supplier?->supplier_name ?: $order->supplier_name }}</td>
                        <td class="p-3">{{ $order->purchaseRequisition?->procurement_category ?: '-' }}</td>
                        <td class="p-3">ZMW {{ number_format($order->po_amount, 2) }}</td>
                        <td class="p-3">{{ $order->forwarded_to_stores_at?->format('d M Y H:i') }}</td>
                        <td class="p-3">
                            <span class="rounded-full bg-blue-100 px-3 py-1 font-semibold text-blue-800">
                                {{ str($order->stores_status ?: 'pending')->replace('_', ' ')->title() }}
                            </span>
                        </td>
                        <td class="p-3">
                            <a href="{{ route('stores.show', $order) }}"
                               class="font-semibold text-indigo-700 hover:underline">
                                Open
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-8 text-center text-gray-500">
                            No paid Purchase Orders are awaiting Stores processing.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $orders->links() }}
</div>
@endsection
