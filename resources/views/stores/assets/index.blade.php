@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-7xl space-y-6" x-data="{ addOpen: {{ request('po') ? 'true' : 'false' }}, disposal: null }">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold uppercase text-indigo-700">Stores Officer Module</p>
            <h1 class="text-3xl font-bold">Asset Register</h1>
        </div>
        <button type="button" @click="addOpen = !addOpen"
                class="rounded bg-indigo-700 px-5 py-2 font-semibold text-white">
            Add Assets
        </button>
    </div>

    @if(session('success'))
        <div class="rounded bg-green-100 p-4 text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded bg-red-100 p-4 text-red-800">{{ $errors->first() }}</div>
    @endif

    <form x-show="addOpen" x-cloak method="POST"
          action="{{ route('asset-register.store') }}"
          class="grid gap-4 rounded-xl border border-indigo-200 bg-indigo-50 p-6 md:grid-cols-2">
        @csrf
        <h2 class="text-xl font-bold md:col-span-2">Add Asset</h2>
        <label>
            <span class="block text-sm font-semibold">Paid Purchase Order</span>
            <select name="po_id" class="mt-1 w-full rounded border-gray-300" required>
                <option value="">Select Purchase Order</option>
                @foreach($purchaseOrders as $order)
                    <option value="{{ $order->id }}" @selected((string) old('po_id', request('po')) === (string) $order->id)>
                        {{ $order->po_number }} - {{ $order->supplier_name }}
                    </option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="block text-sm font-semibold">Asset Name</span>
            <input name="asset_name" value="{{ old('asset_name') }}"
                   class="mt-1 w-full rounded border-gray-300" required>
        </label>
        <label>
            <span class="block text-sm font-semibold">Asset Category</span>
            <input name="asset_category" value="{{ old('asset_category') }}"
                   placeholder="ICT Equipment, Furniture, Plant, Vehicle..."
                   class="mt-1 w-full rounded border-gray-300" required>
        </label>
        <label>
            <span class="block text-sm font-semibold">Asset Tag Number</span>
            <input name="asset_tag_number" value="{{ old('asset_tag_number') }}"
                   class="mt-1 w-full rounded border-gray-300" required>
        </label>
        <label>
            <span class="block text-sm font-semibold">Serial Number</span>
            <input name="serial_number" value="{{ old('serial_number') }}"
                   class="mt-1 w-full rounded border-gray-300">
        </label>
        <label>
            <span class="block text-sm font-semibold">Acquired Date</span>
            <input type="date" name="acquired_date"
                   value="{{ old('acquired_date', now()->toDateString()) }}"
                   class="mt-1 w-full rounded border-gray-300" required>
        </label>
        <div class="md:col-span-2">
            <button class="rounded bg-indigo-700 px-5 py-2 font-semibold text-white">
                Save Asset
            </button>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl bg-white shadow">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-100">
                <tr>
                    <th class="p-3">Asset ID</th>
                    <th class="p-3">Asset</th>
                    <th class="p-3">Category</th>
                    <th class="p-3">PO</th>
                    <th class="p-3">Serial No.</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse($assets as $asset)
                    <tr>
                        <td class="p-3 font-semibold">{{ $asset->asset_tag_number }}</td>
                        <td class="p-3">{{ $asset->asset_name ?: $asset->inventoryItem?->item_name }}</td>
                        <td class="p-3">{{ $asset->asset_category ?: $asset->inventoryItem?->category }}</td>
                        <td class="p-3">{{ $asset->purchaseOrder?->po_number ?: '-' }}</td>
                        <td class="p-3">{{ $asset->serial_number ?: '-' }}</td>
                        <td class="p-3">{{ str($asset->status)->replace('_', ' ')->title() }}</td>
                        <td class="p-3">
                            @if($asset->status !== 'disposed')
                                <button type="button"
                                        @click="disposal = {{ $asset->id }}"
                                        class="font-semibold text-red-700">
                                    Disposal
                                </button>
                                <form x-show="disposal === {{ $asset->id }}" x-cloak
                                      method="POST"
                                      action="{{ route('asset-register.dispose', $asset) }}"
                                      class="mt-3 rounded border border-red-200 bg-red-50 p-3">
                                    @csrf
                                    @method('PATCH')
                                    <textarea name="remarks" rows="2"
                                              placeholder="Required disposal remarks"
                                              class="w-full rounded border-gray-300" required></textarea>
                                    <button class="mt-2 rounded bg-red-700 px-3 py-1 font-semibold text-white">
                                        Confirm Disposal
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-gray-500">{{ $asset->disposal_remarks }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="p-8 text-center text-gray-500">No assets recorded.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $assets->links() }}
</div>
@endsection
