@extends('layouts.app')

@section('content')

<div class="bg-white shadow rounded-lg p-6">

    <div class="mb-6 flex items-center justify-between">

        <h1 class="text-2xl font-bold">
            Memos
        </h1>

        <a href="{{ route('dashboard') }}"
           class="text-sm font-semibold text-blue-700 hover:underline">
            Back to Dashboard
        </a>

    </div>

    <table class="min-w-full border border-gray-200">

        <thead class="bg-gray-100">
            <tr>
                <th class="p-3 border">Memo Number</th>
                <th class="p-3 border">Type</th>
                <th class="p-3 border">Department</th>
                <th class="p-3 border">Amount</th>
                <th class="p-3 border">Status</th>
                <th class="p-3 border">Action</th>
            </tr>
        </thead>

        <tbody>

            @forelse($memos as $memo)

                <tr>
                    <td class="p-3 border">
                        {{ $memo->memo_number }}
                    </td>

                    <td class="p-3 border">
                        {{ $memo->memo_type }}
                    </td>

                    <td class="p-3 border">
                        {{ $memo->department->name ?? 'N/A' }}
                    </td>

                    <td class="p-3 border">
                        ZMW {{ number_format($memo->estimated_amount ?? 0, 2) }}
                    </td>

                    <td class="p-3 border">
                        <span class="px-2 py-1 rounded text-sm bg-gray-100">
                            {{ $memo->status }}
                        </span>
                    </td>

                    <td class="p-3 border">
                        <a
                            href="{{ route('memos.show', $memo->id) }}"
                            class="text-blue-600 hover:underline"
                        >
                            👁 View
                        </a>
                    </td>
                </tr>

            @empty

                <tr>
                    <td colspan="6"
                        class="p-4 text-center text-gray-500">
                        No memos found.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

</div>

@endsection
