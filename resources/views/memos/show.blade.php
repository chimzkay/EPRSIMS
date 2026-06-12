@extends('layouts.app')

@section('content')

@php
    $estimatedRequestTotal = $memo->purchaseRequisitions->isNotEmpty()
        ? $memo->purchaseRequisitions->sum('total_estimated_amount')
        : ($memo->estimated_amount ?? 0);
@endphp

<div class="bg-white shadow rounded-lg p-6">

    @if(session('success'))
        <div class="mb-4 bg-green-100 text-green-800 px-4 py-3 rounded">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
         <div class="mb-4 bg-red-100 text-red-800 px-4 py-3 rounded">
            {{ session('error') }}
         </div>
    @endif

    @if($errors->any())
        <div class="mb-4 bg-red-100 text-red-800 px-4 py-3 rounded">
            <ul class="list-disc ml-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="flex justify-between items-center mb-6">

        <div>
            <h1 class="text-2xl font-bold">
                Memo Workspace
            </h1>

            <p class="text-sm text-gray-500">
                {{ $memo->memo_number }} · {{ $memo->memo_type }}
            </p>
        </div>

        <a href="{{ route('dashboard') }}"
           class="bg-gray-600 text-white px-4 py-2 rounded">
            Back
        </a>

    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <div class="lg:col-span-2">

            <div class="border rounded-lg p-4 mb-6">

                <h2 class="font-bold text-lg mb-4">
                    Memo Details
                </h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                    <div>
                        <strong>Memo Number:</strong><br>
                        {{ $memo->memo_number }}
                    </div>

                    <div>
                        <strong>Workflow Type:</strong><br>
                        {{ $memo->path_type }}
                    </div>

                    <div>
                        <strong>Memo Type:</strong><br>
                        {{ $memo->memo_type }}
                    </div>

                    <div class="md:col-span-2">
                        <strong>Subject:</strong><br>
                        {{ $memo->subject ?: $memo->memo_type }}
                    </div>

                    <div>
                        <strong>Department:</strong><br>
                        {{ $memo->department->name ?? 'N/A' }}
                    </div>

                    <div>
                        <strong>Requested By:</strong><br>
                        {{ $memo->requestingOfficer->name ?? 'N/A' }}
                    </div>

                    @if(! in_array(
                        $memo->path_type,
                        ['NON_PAYMENT_ADMINISTRATIVE', 'FUEL_DRAWING'],
                        true
                    ))
                    <div>
                        <strong>Estimated Amount:</strong><br>
                        ZMW {{ number_format($memo->estimated_amount ?? 0, 2) }}
                    </div>

                    <div>
                        <strong>Estimated Total Request Amount:</strong><br>
                        <span class="font-semibold text-blue-900">
                            ZMW {{ number_format($estimatedRequestTotal, 2) }}
                        </span>
                    </div>
                    @endif

                    <div>
                        <strong>Date Created:</strong><br>
                        {{ $memo->created_at?->format('d M Y H:i') }}
                    </div>

                    <div>
                        <strong>Current Status:</strong><br>
                        <span class="px-2 py-1 rounded text-sm bg-yellow-100">
                            {{ $memo->status }}
                        </span>
                    </div>

                </div>

            </div>

            @if(! in_array(
                $memo->path_type,
                ['NON_PAYMENT_ADMINISTRATIVE', 'FUEL_DRAWING'],
                true
            ))
            <div class="mb-6 rounded-lg border p-4">
                <h2 class="mb-4 text-lg font-bold">Budget Allocation</h2>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-3 py-2 text-left">Programme / Activity</th>
                                <th class="px-3 py-2 text-right">Allocated</th>
                                <th class="px-3 py-2 text-right">Available</th>
                                <th class="px-3 py-2 text-right">Requested</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            @forelse($memo->budgetAllocations as $row)
                                <tr>
                                    <td class="px-3 py-3">
                                        <div class="font-semibold">
                                            {{ $row->budgetAllocation?->item_description }}
                                        </div>
                                        <div class="text-xs text-gray-600">
                                            {{ $row->budgetAllocation?->department_name }}
                                            · {{ $row->budgetAllocation?->programme_name }}
                                            · {{ $row->budgetAllocation?->sub_programme_name }}
                                        </div>
                                        @if($row->purpose)
                                            <div class="mt-1 text-sm">{{ $row->purpose }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right">
                                        ZMW {{ number_format($row->budgetAllocation?->allocated_amount ?? 0, 2) }}
                                    </td>
                                    <td class="px-3 py-3 text-right">
                                        ZMW {{ number_format($row->budgetAllocation?->available_amount ?? 0, 2) }}
                                    </td>
                                    <td class="px-3 py-3 text-right font-semibold">
                                        ZMW {{ number_format($row->requested_amount, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-3 py-6 text-center text-gray-500">No budget allocation recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

            @if($memo->fuelRequisition)
                @php
                    $fuelItem = $memo->fuelRequisition->items->first();
                @endphp
                <div class="mb-6 rounded-lg border border-amber-300 bg-amber-50 p-4">
                    <h2 class="mb-3 text-lg font-bold text-amber-950">
                        Fuel Drawing Request
                    </h2>
                    <p class="mb-4 text-sm text-amber-800">
                        Fuel was previously purchased and is being requested for release from the recorded holding location.
                    </p>
                    <div class="grid gap-3 md:grid-cols-2">
                        <div>
                            <strong>Fuel Request Number:</strong><br>
                            {{ $memo->fuelRequisition->fuel_req_number }}
                        </div>
                        <div>
                            <strong>Drawing Date:</strong><br>
                            {{ $memo->fuelRequisition->request_date?->format('d M Y') }}
                        </div>
                        <div class="md:col-span-2">
                            <strong>Activity / Purpose:</strong><br>
                            {{ $memo->fuelRequisition->purpose }}
                        </div>
                        <div>
                            <strong>Fuel Held At:</strong><br>
                            {{ $memo->fuelRequisition->source_location }}
                        </div>
                        <div>
                            <strong>Driver / Responsible Officer:</strong><br>
                            {{ $memo->fuelRequisition->driver_name }}
                        </div>
                        <div>
                            <strong>Vehicle / Equipment:</strong><br>
                            {{ $memo->fuelRequisition->vehicle_registration }}
                        </div>
                        <div>
                            <strong>Fuel Requested:</strong><br>
                            {{ number_format($fuelItem?->liters ?? 0, 2) }}
                            litres {{ $fuelItem?->fuel_type }}
                        </div>
                    </div>
                </div>
            @endif

            @if($memo->funds_status || $memo->selectedCouncilBankAccount)
                <div class="mb-6 rounded-lg border border-emerald-300 bg-emerald-50 p-4">
                    <h2 class="mb-3 text-lg font-bold text-emerald-950">
                        Director Finance Instruction
                    </h2>
                    <div class="grid gap-3 md:grid-cols-2">
                        <div>
                            <strong>Funds Status:</strong><br>
                            {{ $memo->funds_status ?: 'Pending decision' }}
                        </div>
                        <div>
                            <strong>Council Bank Account:</strong><br>
                            {{ $memo->selectedCouncilBankAccount?->account_name ?: 'Not selected' }}
                        </div>
                        <div class="md:col-span-2">
                            <strong>Comment / Voucher Instruction:</strong><br>
                            {{ $memo->finance_comment ?: 'No instruction recorded.' }}
                        </div>
                    </div>
                </div>
            @endif

            @if(
                $memo->paymentSchedule
                && in_array(
                    $memo->memo_type,
                    config('ewams.modules.administrative_payments.claim_schedule_types', []),
                    true
                )
            )
                <div class="mb-6 rounded-lg border border-blue-200 bg-blue-50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-bold text-blue-950">Officer Claim Schedule</h2>
                            <p class="text-sm text-blue-800">
                                Manage officer rows, claim components, banking details and signatures.
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('memos.claims.show', $memo) }}"
                               class="rounded bg-blue-700 px-4 py-2 text-white">
                                Open Claim Schedule
                            </a>
                            @if(
                                $memo->claimSchedule?->items->isNotEmpty()
                                && (
                                    auth()->user()->hasEffectiveRole('Director Finance')
                                    || auth()->user()->isSystemAdmin()
                                )
                            )
                                <a href="{{ route('memos.claims.payment-schedule.csv', $memo) }}"
                                   class="rounded bg-emerald-700 px-4 py-2 font-semibold text-white">
                                    Download Payment Schedule CSV
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            @if($memo->purchaseRequisitions->isNotEmpty())
                @php
                    $purchaseRequisition = $memo->purchaseRequisitions->first();
                    $purchaseOrder = $purchaseRequisition->latestPurchaseOrder;
                @endphp
                <div class="mb-6 rounded-lg border border-indigo-200 bg-indigo-50 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-bold text-indigo-950">
                                Purchase Requisition {{ $purchaseRequisition->pr_number }}
                            </h2>
                            <p class="text-sm text-indigo-800">
                                {{ $purchaseRequisition->items->count() }} item(s),
                                ZMW {{ number_format($purchaseRequisition->total_estimated_amount, 2) }}.
                            </p>
                        </div>
                        <div class="flex flex-col gap-2">
                            <a href="{{ route('memos.requisitions.show', $memo) }}"
                               class="rounded bg-indigo-700 px-4 py-2 text-center text-white">
                                Open Purchase Requisition
                            </a>
                            @if($purchaseOrder)
                                <a href="{{ route('memos.requisitions.purchase-order.print', $memo) }}"
                                   target="_blank"
                                   class="rounded bg-blue-700 px-4 py-2 text-center text-white">
                                    Open Purchase Order
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <div class="border rounded-lg p-4 mb-6">

                <h2 class="font-bold text-lg mb-4">
                    Memo Description
                </h2>

                <p class="text-gray-700 leading-relaxed">
                    {{ $memo->description ?? 'No description provided.' }}
                </p>

            </div>

            <div id="memo-attachments" class="border rounded-lg p-4 mb-6 scroll-mt-4">

    <h2 class="font-bold text-lg mb-4">
        Attachments
    </h2>

    @if(
        auth()->user()->hasEffectiveRole('Accounts Officer')
        || auth()->user()->isSystemAdmin()
    )
    <form
        action="{{ route('memos.attachments.store', $memo->id) }}"
        method="POST"
        enctype="multipart/form-data"
        class="mb-4"
    >

        @csrf

        <div class="flex flex-col md:flex-row gap-2">

            <select name="document_category" class="border rounded px-3 py-2">
                @if($retirementRequired)
                    <option value="retirement_receipt">Retirement Receipt (closes transaction)</option>
                @endif
                <option value="payment_voucher">Payment Voucher (accounting system)</option>
            </select>

            <input
                type="file"
                name="attachment"
                class="border rounded px-3 py-2 w-full"
                required
            >

            <button
                type="submit"
                class="bg-blue-600 text-white px-4 py-2 rounded"
            >
                Upload
            </button>

        </div>

        <p class="text-xs text-gray-500 mt-2">
            Allowed files: PDF, Word, Excel. Maximum size: 10MB.
        </p>

    </form>
    @else
        <p class="mb-4 text-sm text-gray-600">
            Supporting documents were supplied during memo creation. Approvers have view and download access only.
        </p>
    @endif

    @php
        $attachments = $memo->attachments()->latest()->get();
    @endphp

    @if($attachments->count() > 0)

        <div class="space-y-2">

            @foreach($attachments as $attachment)

                <div class="flex flex-col md:flex-row md:justify-between md:items-center border rounded p-3 gap-3">

                    <div>

                        <div class="font-medium">
                            📄 {{ $attachment->file_name }}
                        </div>

                        <p class="text-xs text-gray-500">
                            Uploaded on {{ $attachment->created_at?->format('d M Y H:i') }}
                        </p>

                        <p class="text-xs text-gray-500">
                            {{ strtoupper($attachment->file_type ?? 'FILE') }}
                            ·
                            {{ number_format(($attachment->file_size ?? 0) / 1024, 2) }} KB
                        </p>
                        <span class="mt-1 inline-block rounded bg-blue-100 px-2 py-1 text-xs font-semibold text-blue-800">
                            {{ str($attachment->document_category)
                                ->replace('_', ' ')
                                ->title() }}
                        </span>
                        @if($attachment->document_category === 'approved_public_notice')
                            <span class="mt-1 inline-block rounded bg-green-100 px-2 py-1 text-xs font-semibold text-green-800">
                                Council Secretary Signed Copy
                            </span>
                        @endif

                    </div>

                    <div class="flex gap-2">

                        <a
                            href="{{ route('attachments.view', $attachment->id) }}"
                            target="_blank"
                            class="bg-green-600 text-white px-3 py-1 rounded text-sm"
                        >
                            View
                        </a>

                        <a
                            href="{{ route('attachments.download', $attachment->id) }}"
                            class="bg-gray-700 text-white px-3 py-1 rounded text-sm"
                        >
                            Download
                        </a>

                        @if(
                            auth()->user()->isSystemAdmin()
                            || (
                                $attachment->uploaded_by === auth()->id()
                                && in_array(
                                    $attachment->document_category,
                                    ['retirement_receipt', 'payment_voucher'],
                                    true
                                )
                            )
                        )
                        <form
                            action="{{ route('attachments.destroy', $attachment->id) }}"
                            method="POST"
                            onsubmit="return confirm('Delete this attachment?')"
                        >

                            @csrf
                            @method('DELETE')

                            <button
                                type="submit"
                                class="bg-red-600 text-white px-3 py-1 rounded text-sm"
                            >
                                Delete
                            </button>

                        </form>
                        @endif

                    </div>

                </div>

            @endforeach

        </div>

    @else

        <p class="text-gray-500">
            No attachments uploaded yet.
        </p>

    @endif

</div>

        </div>

        <div>

            <div class="border rounded-lg p-4 mb-6">

                <h2 class="font-bold text-lg mb-4">
                    Workflow Actions
                </h2>

                @php
                    $hasCouncilSecretaryStamp = $memo->approvalActions->contains(
                        fn ($action) =>
                            $action->role_required === 'Council Secretary'
                            && $action->decision === 'Approved'
                            && $action->stamp_applied_at
                    );
                @endphp

                @if($hasCouncilSecretaryStamp)
                    <div class="mb-4 space-y-2 border-b pb-4">
                        <p class="text-sm font-semibold text-gray-700">
                            Approved Document
                        </p>
                        <a href="{{ route('memos.approved-document', $memo) }}"
                           target="_blank"
                           class="block rounded bg-blue-600 px-4 py-2 text-center text-white">
                            View Approved Document
                        </a>
                        <a href="{{ route('memos.download', $memo) }}"
                           class="block rounded bg-green-600 px-4 py-2 text-center text-white">
                            Download Approved Document
                        </a>
                        @if($memo->memo_type !== 'Public Notice')
                            <a href="{{ route('memos.print', $memo) }}"
                               class="block rounded bg-gray-700 px-4 py-2 text-center text-white">
                                Browser Print (A4)
                            </a>
                        @endif
                    </div>
                @endif


      @if(
          $memo->status === 'Draft'
          && $memo->requesting_officer_id === auth()->id()
          && $memo->purchaseRequisitions->isEmpty()
      )

          <div class="space-y-3">

              <div class="rounded-lg border border-blue-200 bg-blue-50 p-3">
                  <p class="mb-2 text-sm font-semibold text-blue-950">
                      Review before submitting to HOD
                  </p>
                  <div class="grid gap-2">
                      <a href="{{ route('memos.preview', $memo) }}"
                         target="_blank"
                         class="block rounded border border-blue-700 bg-white px-4 py-2 text-center font-semibold text-blue-700">
                          View Memo
                      </a>
                      @if(in_array(
                          $memo->memo_type,
                          config('ewams.modules.administrative_payments.claim_schedule_types', []),
                          true
                      ))
                          <a href="{{ route('memos.claims.show', $memo) }}"
                             class="block rounded border border-blue-700 bg-white px-4 py-2 text-center font-semibold text-blue-700">
                              View Claim Schedule
                          </a>
                      @endif
                      <a href="#memo-attachments"
                         class="block rounded border border-blue-700 bg-white px-4 py-2 text-center font-semibold text-blue-700">
                          View Uploaded Documents
                      </a>
                  </div>
              </div>

              <form action="{{ route('memos.submit-draft', $memo) }}"
                    method="POST">
                  @csrf

                  <button type="submit"
                          class="w-full rounded bg-blue-600 px-4 py-2 text-white">
                      Submit Draft to Workflow
                  </button>
              </form>

          </div>

      @elseif($memo->status === 'Returned to Requesting Officer')

        <div class="space-y-3">

            <form action="{{ route('memos.resubmit', $memo->id) }}"
                  method="POST">
                @csrf

                <button type="submit"
                        class="w-full bg-blue-600 text-white px-4 py-2 rounded">
                    🔄 Resubmit Memo
                </button>
            </form>

        </div>

    @elseif(false)

            <div class="space-y-3">

                <a href="{{ route('memos.print', $memo->id) }}"
                    class="block text-center bg-blue-600 text-white px-4 py-2 rounded">
                     🖨 Print Approved Memo
                </a>

                <a href="{{ route('memos.download', $memo->id) }}"
                     class="block text-center bg-green-600 text-white px-4 py-2 rounded">
                    📄 Download Approved Memo
                </a>

            </div>

         @elseif($canProcess)

            <div class="space-y-3">
                <div class="rounded border border-blue-200 bg-blue-50 p-3">
                    <p class="font-semibold text-blue-900">
                        Processing Assignment
                    </p>
                    <p class="mt-1 text-sm text-blue-800">
                        {{ $processingDelegation->reason }}
                    </p>
                    <p class="mt-2 text-xs text-blue-700">
                        Submit your completed processing back to
                        {{ $processingDelegation->delegatedBy?->name ?? 'the assigning head' }}.
                        You cannot approve or sign this workflow stage.
                    </p>
                </div>

                <form action="{{ route('memos.submit-processing', $memo) }}"
                      method="POST">
                    @csrf
                    <textarea name="submission_comment"
                              rows="5"
                              class="mb-2 w-full rounded border p-2"
                              placeholder="Describe the processing completed, findings, and recommendation..."
                              required></textarea>
                    <button type="submit"
                            class="w-full rounded bg-blue-700 px-4 py-2 text-white">
                        Submit Processing to Head
                    </button>
                </form>
            </div>

         @elseif($canAct)

            <div class="space-y-3">

                @if($processingDelegation)
                    <div class="rounded border p-3
                        {{ $processingDelegation->status === 'Submitted'
                            ? 'border-green-200 bg-green-50'
                            : 'border-amber-200 bg-amber-50' }}">
                        <p class="font-semibold">
                            Processing {{ $processingDelegation->status }}
                        </p>
                        <p class="mt-1 text-sm">
                            Assigned to:
                            {{ $processingDelegation->delegatedTo?->name ?? 'Officer' }}
                        </p>
                        @if($processingDelegation->submission_comment)
                            <p class="mt-2 whitespace-pre-line text-sm">
                                {{ $processingDelegation->submission_comment }}
                            </p>
                        @else
                            <p class="mt-2 text-sm">
                                Approval controls will become available after the officer submits.
                            </p>
                        @endif
                    </div>
                @endif

                @if($canApprove)
                @php
                    $cpoRequisition = $currentAction?->role_required
                        === 'Chief Procurement Officer'
                            ? $memo->purchaseRequisitions->first()
                            : null;
                    $cpoClassificationMissing = $cpoRequisition
                        && (
                            empty($cpoRequisition->procurement_category)
                            || empty($cpoRequisition->procurement_method)
                        );
                    $isFinalFinanceStep =
                        $currentAction?->role_required === 'Director Finance'
                        && $memo->approvalActions->contains(
                            fn ($action) =>
                                $action->step_order < $currentAction->step_order
                                && $action->role_required === 'Accounts Officer'
                                && in_array(
                                    $action->status,
                                    ['Approved', 'Completed'],
                                    true
                                )
                        );
                    $nextWorkflowRole = $memo->approvalActions
                        ->where('step_order', '>', $currentAction?->step_order)
                        ->sortBy('step_order')
                        ->first()?->role_required;
                    $isVoucherFinanceStep =
                        $currentAction?->role_required === 'Director Finance'
                        && $nextWorkflowRole === 'Accounts Officer';
                @endphp
                <form action="{{ route('memos.approve', $memo->id) }}"
                    method="POST"
                    x-data="memoApprovalSignature()"
                    @submit="capture"
                    @if($isFinalFinanceStep)
                        onsubmit="window.open('{{ config('ewams.cross_cutting.indo_zambia_corporate_banking_url') }}', '_blank', 'noopener');"
                    @endif
                >
                    @csrf

                    @if($cpoClassificationMissing)
                        <div class="mb-3 rounded border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
                            <p class="font-semibold">Procurement classification is incomplete.</p>
                            <p class="mt-1">
                                Select the procurement method before signing and approving.
                            </p>
                            <a href="{{ route('memos.requisitions.show', $memo) }}"
                               class="mt-2 inline-block font-semibold text-blue-700 underline">
                                Open Purchase Requisition
                            </a>
                        </div>
                    @endif

                    @if(in_array($currentAction?->role_required, [
                        'HOD',
                        'Council Secretary',
                        'Chief Procurement Officer',
                        'Internal Auditor',
                        'Director Finance',
                        'Head of Stores',
                    ], true))
                        <div class="mb-3 rounded border bg-gray-50 p-3">
                            <p class="mb-2 text-sm font-semibold">Approval Signature</p>
                            <div class="mb-2 flex gap-4 text-sm">
                                <label>
                                    <input type="radio" name="signature_type"
                                           value="system" x-model="type">
                                    System-generated from my account
                                </label>
                                <label>
                                    <input type="radio" name="signature_type"
                                           value="drawn" x-model="type">
                                    Signature pad
                                </label>
                            </div>
                            <div x-show="type === 'system'" class="rounded bg-white p-3">
                                <img src="{{ auth()->user()->signature_data
                                    ?: \App\Models\User::dummySignatureData(auth()->user()->name) }}"
                                     class="h-16 w-56 object-contain object-left"
                                     alt="System-generated test signature">
                                <p class="mt-1 text-xs text-gray-500">
                                    Dummy signature for testing
                                </p>
                            </div>
                            <div x-show="type === 'drawn'" x-cloak>
                                <canvas x-ref="pad" width="320" height="120"
                                        @pointerdown="start"
                                        @pointermove="draw"
                                        @pointerup="stop"
                                        @pointerleave="stop"
                                        class="w-full touch-none rounded border bg-white"></canvas>
                                <button type="button" @click="clear"
                                        class="mt-2 text-sm font-semibold text-red-700">
                                    Clear signature
                                </button>
                            </div>
                            <input type="hidden" name="signature_data" x-model="data">
                        </div>
                    @endif

                    @if(
                        $isVoucherFinanceStep
                    )
                        <label class="mb-1 block text-sm font-semibold">Council Bank Account</label>
                        <select name="council_bank_account_id"
                                class="mb-2 w-full rounded border p-2" required>
                            <option value="">Select Indo account</option>
                            @foreach($councilBankAccounts as $account)
                                <option value="{{ $account->id }}">
                                    {{ $account->account_name }}
                                    · ZMW {{ number_format($account->opening_balance, 2) }}
                                </option>
                            @endforeach
                        </select>
                    @endif

                    <textarea name="comment" rows="3"
                              class="mb-2 w-full rounded border p-2"
                              placeholder="{{ $currentAction?->role_required === 'Director Finance'
                                  ? ($isFinalFinanceStep
                                      ? 'Payment processing confirmation/reference...'
                                      : 'Instruction to Accounts Officer for voucher creation...')
                                  : 'Approval comment (optional)' }}"
                              @required($currentAction?->role_required === 'Director Finance')></textarea>

                    <button type="submit"
                            @disabled($cpoClassificationMissing)
                            class="w-full rounded px-4 py-2 text-white
                                {{ $cpoClassificationMissing
                                    ? 'cursor-not-allowed bg-gray-400'
                                    : 'bg-green-600' }}">
                         @if($currentAction?->role_required === 'Council Secretary')
                             Approve and Apply Digital Stamp
                         @elseif($isFinalFinanceStep)
                             Sign and Process Payment
                         @elseif(in_array($currentAction?->role_required, [
                             'HOD',
                             'Chief Procurement Officer',
                             'Internal Auditor',
                             'Director Finance',
                             'Head of Stores',
                         ], true))
                             Digitally Sign and Approve
                         @else
                             Approve
                         @endif
                    </button>
                </form>

                @if($isFinalFinanceStep)
                    <a href="{{ config('ewams.cross_cutting.indo_zambia_corporate_banking_url') }}"
                       target="_blank"
                       rel="noopener"
                       class="block rounded bg-blue-950 px-4 py-2 text-center font-semibold text-white">
                        Open Indo Zambia Corporate Banking
                    </a>
                @endif

                @if($currentAction?->role_required === 'Director Finance')
                    <form action="{{ route('memos.pending-funds', $memo) }}" method="POST">
                        @csrf
                        <select name="council_bank_account_id"
                                class="mb-2 w-full rounded border p-2">
                            <option value="">Account not yet selected</option>
                            @foreach($councilBankAccounts as $account)
                                <option value="{{ $account->id }}">{{ $account->account_name }}</option>
                            @endforeach
                        </select>
                        <textarea name="comment" rows="3"
                                  class="mb-2 w-full rounded border p-2"
                                  placeholder="Reason funds are currently unavailable..." required></textarea>
                        <button class="w-full rounded bg-amber-600 px-4 py-2 text-white">
                            Put on Pending Funds
                        </button>
                    </form>
                @endif

                <form action="{{ route('memos.return', $memo->id) }}"
                      method="POST">

                    @csrf

                    <select name="return_to_role"
                            class="w-full border rounded p-2 mb-2"
                            required>
                        <option value="">---- Return To----</option>
                        @if($currentAction?->role_required === 'Council Secretary')
                            <option value="HOD">HOD</option>
                        @else
                            <option value="Requesting Officer">Requesting Officer</option>
                            <option value="HOD">HOD</option>
                            <option value="Procurement">Procurement</option>
                            <option value="Audit">Audit</option>
                            <option value="Director Finance">Director Finance</option>
                            <option value="Accounts Officer">Accounts Officer</option>
                        @endif
                    </select>

                    <textarea
                        name="comment"
                        rows="3"
                        class="w-full border rounded p-2 mb-2"
                        placeholder="Enter return remarks..."
                        required></textarea>

                    <button type="submit"
                            class="w-full bg-red-600 text-white px-4 py-2 rounded">
                        Return with Remarks
                    </button>
                </form>

                <form action="{{ route('memos.reject', $memo) }}" method="POST"
                      onsubmit="return confirm('Reject this memo?')">
                    @csrf
                    <textarea name="comment" rows="3"
                              class="mb-2 w-full rounded border p-2"
                              placeholder="Reason for rejection..." required></textarea>
                    <button class="w-full rounded bg-red-800 px-4 py-2 text-white">
                        Reject Memo
                    </button>
                </form>
                @endif

                @if($delegateUsers->isNotEmpty())
                    <form action="{{ route('memos.delegate', $memo) }}" method="POST"
                          class="border-t pt-3">
                        @csrf

                        <label class="mb-1 block text-sm font-semibold">
                            Assign processing task
                        </label>

                        <select name="delegated_to"
                                class="mb-2 w-full rounded border p-2"
                                required>
                            <option value="">Select officer</option>
                            @foreach($delegateUsers as $delegateUser)
                                <option value="{{ $delegateUser->id }}">
                                    {{ $delegateUser->name }}
                                    @if($delegateUser->role)
                                        - {{ $delegateUser->role->name }}
                                    @endif
                                    @if($delegateUser->departmentUnit)
                                        ({{ $delegateUser->departmentUnit->name }})
                                    @endif
                                </option>
                            @endforeach
                        </select>

                        <textarea name="reason"
                                  rows="2"
                                  class="mb-2 w-full rounded border p-2"
                                  placeholder="Processing instructions"
                                  required></textarea>

                        <button type="submit"
                                class="w-full rounded bg-gray-700 px-4 py-2 text-white">
                            Assign Processing
                        </button>
                    </form>
                @endif

            </div>

         @else

            <p class="text-sm text-gray-500">
                This memo is not awaiting action from your account.
            </p>

         @endif
            </div>

            <div class="border rounded-lg p-4">

                <h2 class="font-bold text-lg mb-4">
                    Workflow History
                </h2>

                @if($memo->approvalActions->count())

                    <div class="space-y-4">

                        @foreach($memo->approvalActions as $action)

                            <div class="border-b pb-3">

                                <div class="font-semibold">
                                    {{ ucfirst($action->decision ?? 'Pending') }}
                                </div>

                                <div class="text-sm text-gray-600">
                                    Role:
                                    {{ $action->role_required ?? 'N/A' }}
                                </div>

                                <div class="text-sm text-gray-600">
                                    Assigned To:
                                    {{ $action->assignedUser?->name ?? 'N/A' }}
                                </div>

                                <div class="text-sm text-gray-600">
                                    Action By:
                                    {{ $action->actionUser?->name ?? 'System' }}
                                </div>

                                <div class="text-sm text-gray-600">
                                    Status:
                                    {{ ucfirst($action->status ?? 'Pending') }}
                                </div>

                                <div class="text-sm text-gray-600">
                                    Date:
                                    {{ $action->action_time ?? $action->created_at?->format('d M Y H:i') }}
                                </div>

                                @if($action->comment)

                                    <div class="mt-2 text-sm">
                                        <strong>Remarks:</strong>
                                        {{ $action->comment }}
                                    </div>

                                @endif

                            </div>

                        @endforeach

                    </div>

                @else

                    <p class="text-gray-500">
                        No workflow actions recorded.
                    </p>

                @endif

            </div>

        </div>

    </div>

</div>

<script>
function memoApprovalSignature() {
    return {
        type: 'system',
        data: '',
        drawing: false,
        context() {
            const context = this.$refs.pad?.getContext('2d');
            if (context) {
                context.lineWidth = 2;
                context.lineCap = 'round';
                context.strokeStyle = '#111827';
            }
            return context;
        },
        point(event) {
            const rect = this.$refs.pad.getBoundingClientRect();
            return {
                x: (event.clientX - rect.left) * (this.$refs.pad.width / rect.width),
                y: (event.clientY - rect.top) * (this.$refs.pad.height / rect.height)
            };
        },
        start(event) {
            if (this.type !== 'drawn') return;
            this.drawing = true;
            const point = this.point(event);
            const context = this.context();
            context.beginPath();
            context.moveTo(point.x, point.y);
        },
        draw(event) {
            if (!this.drawing) return;
            const point = this.point(event);
            const context = this.context();
            context.lineTo(point.x, point.y);
            context.stroke();
        },
        stop() {
            this.drawing = false;
        },
        clear() {
            const context = this.context();
            context.clearRect(0, 0, this.$refs.pad.width, this.$refs.pad.height);
            this.data = '';
        },
        capture(event) {
            if (this.type === 'drawn') {
                this.data = this.$refs.pad.toDataURL('image/png');
                if (!this.data) event.preventDefault();
            } else {
                this.data = '';
            }
        }
    };
}
</script>

@endsection
