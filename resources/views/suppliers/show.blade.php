@extends('layouts.app')

@section('content')
<div class="mx-auto max-w-6xl space-y-6"
     x-data="supplierForm(@js($banks), @js((string) $supplier->bank_id), @js((string) $supplier->bank_branch_id))">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold">{{ $supplier->supplier_name }}</h1>
            <p class="text-sm text-gray-600">
                Supplier details, banking and compliance certificates.
            </p>
        </div>
        <a href="{{ route('suppliers.index') }}"
           class="rounded bg-gray-700 px-4 py-2 text-white">Back to Suppliers</a>
    </div>

    @if(session('success'))
        <div class="rounded bg-green-100 p-4 text-green-800">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded bg-red-100 p-4 text-red-800">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('suppliers.update', $supplier) }}"
          class="rounded-xl bg-gray-50 p-6 shadow">
        @csrf
        @method('PATCH')
        <h2 class="mb-4 text-lg font-bold">Supplier Master Details</h2>
        @include('suppliers.partials.form', ['supplier' => $supplier])
        <button class="mt-5 rounded bg-blue-700 px-5 py-2 font-semibold text-white">
            Update Supplier
        </button>
    </form>

    <section class="rounded-xl bg-white p-6 shadow">
        <h2 class="text-lg font-bold">Supplier Compliance Documents</h2>
        <form method="POST"
              action="{{ route('suppliers.documents.store', $supplier) }}"
              enctype="multipart/form-data"
              class="mt-4 flex flex-wrap gap-3">
            @csrf
            <select name="document_category" class="rounded border-gray-300" required>
                <option value="">Select certificate</option>
                <option value="zra_tax_clearance">ZRA Tax Clearance</option>
                <option value="pacra_registration">PACRA Registration</option>
                <option value="pacra_annual_returns">PACRA Annual Returns</option>
                <option value="ncc_certificate">NCC Certificate</option>
                <option value="zppa_registration">ZPPA Registration</option>
                <option value="bank_confirmation">Bank Account Confirmation</option>
                <option value="other_supplier_compliance">Other Compliance Document</option>
            </select>
            <input type="file" name="attachment"
                   class="rounded border border-gray-300 p-2" required>
            <button class="rounded bg-indigo-700 px-4 py-2 font-semibold text-white">
                Upload Certificate
            </button>
        </form>

        <div class="mt-5 grid gap-3 md:grid-cols-2">
            @forelse($supplier->complianceDocuments as $document)
                <div class="flex items-center justify-between rounded border p-3">
                    <div>
                        <p class="font-medium">{{ $document->file_name }}</p>
                        <p class="text-xs uppercase text-gray-500">
                            {{ str_replace('_', ' ', $document->document_category) }}
                        </p>
                    </div>
                    <div class="flex gap-3 text-sm">
                        <a href="{{ route('attachments.view', $document) }}"
                           target="_blank" class="text-blue-700">View</a>
                        <a href="{{ route('attachments.download', $document) }}"
                           class="text-green-700">Download</a>
                    </div>
                </div>
            @empty
                <p class="text-gray-500">No supplier certificates uploaded.</p>
            @endforelse
        </div>
    </section>
</div>

<script>
function supplierForm(banks, initialBankId, initialBranchId) {
    return {
        banks,
        bankId: initialBankId,
        branchId: initialBranchId,
        get branches() {
            return this.banks.find(
                bank => String(bank.id) === String(this.bankId)
            )?.branches || [];
        }
    };
}
</script>
@endsection
