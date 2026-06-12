@extends('layouts.app')

@section('content')

<div class="bg-white shadow rounded-lg p-6">

    <h1 class="text-2xl font-bold mb-6">
        Purchase Requisitions
    </h1>

    @php
        $egpPending = $purchaseRequisitions->where(
            'status',
            'Awaiting e-GP Evaluation'
        );
    @endphp

    @if($egpPending->isNotEmpty())
        <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 p-4">
            <h2 class="font-bold text-amber-950">
                Procurement Pending: Awaiting e-GP Evaluation
            </h2>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach($egpPending as $pendingPr)
                    <a href="{{ route('purchase-requisitions.show', $pendingPr) }}"
                       class="rounded bg-white px-3 py-2 text-sm font-semibold text-amber-900 shadow">
                        {{ $pendingPr->pr_number }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <table class="min-w-full border border-gray-200">

        <thead class="bg-gray-100">
            <tr>
                <th class="p-3 border">PR Number</th>
                <th class="p-3 border">Procurement Type</th>
                <th class="p-3 border">Department</th>
                <th class="p-3 border">Amount</th>
                <th class="p-3 border">Status</th>
                <th class="p-3 border">Action</th>
            </tr>
        </thead>

        <tbody>

            @forelse ($purchaseRequisitions as $pr)

                <tr>

                    <td class="p-3 border">
                        {{ $pr->pr_number }}
                    </td>

                    <td class="p-3 border">
                        {{ $pr->procurement_type }}
                    </td>

                    <td class="p-3 border">
                        {{ $pr->department->name ?? 'N/A' }}
                    </td>

                    <td class="p-3 border">
                        ZMW {{ number_format($pr->total_estimated_amount, 2) }}
                    </td>

                    <td class="p-3 border">
                        <span class="px-2 py-1 rounded text-sm bg-gray-100">
                            {{ $pr->status }}
                        </span>
                    </td>

                    <td class="p-3 border">
                        <a
                            href="{{ route('purchase-requisitions.show', $pr->id) }}"
                            class="text-blue-600 hover:underline"
                        >
                            👁 View
                        </a>
                    </td>

                </tr>

            @empty

                <tr>
                    <td
                        colspan="6"
                        class="p-4 text-center text-gray-500"
                    >
                        No purchase requisitions found.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

</div>

@endsection
