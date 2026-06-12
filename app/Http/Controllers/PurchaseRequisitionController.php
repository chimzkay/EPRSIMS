<?php

namespace App\Http\Controllers;

use App\Models\Memo;
use App\Models\Attachment;
use App\Models\PurchaseRequisition;
use App\Models\PurchaseRequisitionItem;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Rules\AllowedAttachment;
use App\Services\WorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PurchaseRequisitionController extends Controller
{
    /**
     * Display governed PR listing
     */
    public function index()
    {
        $user = auth()->user();

        // Global visibility
        if ($user->canViewAllTransactions()) {

            $purchaseRequisitions =
                PurchaseRequisition::latest()->get();

        }

        // Department visibility
        elseif ($user->canViewDepartmentTransactions()) {

            $purchaseRequisitions =
                PurchaseRequisition::where(
                    'department_id',
                    $user->department_id
                )->latest()->get();

        }

        // Own transactions only
        else {

            $purchaseRequisitions =
                PurchaseRequisition::where(
                    'requesting_officer_id',
                    $user->id
                )->latest()->get();

        }

        return view(
            'purchase-requisitions.index',
            compact('purchaseRequisitions')
        );
    }

    /**
     * Display single PR
     */
    public function show($id)
    {
        $purchaseRequisition = PurchaseRequisition::with([
            'items',
            'memo',
            'department',
            'user',
            'classifier',
            'attachments',
            'latestPurchaseOrder.preparedBy',
            'latestPurchaseOrder.supplier.bank',
            'latestPurchaseOrder.supplier.bankBranch',
        ])->findOrFail($id);

        $this->authorizeView($purchaseRequisition);

        return view('purchase-requisitions.show', [
            'purchaseRequisition' => $purchaseRequisition,
            'canEdit' => $this->canEdit($purchaseRequisition),
            'canClassify' => $this->canClassify($purchaseRequisition),
            'canProcessProcurement' =>
                $this->canProcessProcurement($purchaseRequisition),
            'canSubmitPurchaseOrderToAudit' =>
                $this->canSubmitPurchaseOrderToAudit($purchaseRequisition),
            'suppliers' => $this->activeSuppliers(),
        ]);
    }

    public function showForMemo(Memo $memo)
    {
        $purchaseRequisition = $memo->purchaseRequisitions()
            ->with([
                'items',
                'memo',
                'department',
                'user',
                'classifier',
                'attachments',
                'latestPurchaseOrder.preparedBy',
                'latestPurchaseOrder.supplier.bank',
                'latestPurchaseOrder.supplier.bankBranch',
            ])
            ->firstOrFail();

        $this->authorizeView($purchaseRequisition);

        return view('purchase-requisitions.show', [
            'purchaseRequisition' => $purchaseRequisition,
            'canEdit' => $this->canEdit($purchaseRequisition),
            'canClassify' => $this->canClassify($purchaseRequisition),
            'canProcessProcurement' =>
                $this->canProcessProcurement($purchaseRequisition),
            'canSubmitPurchaseOrderToAudit' =>
                $this->canSubmitPurchaseOrderToAudit($purchaseRequisition),
            'suppliers' => $this->activeSuppliers(),
        ]);
    }

    public function classify(Request $request, Memo $memo)
    {
        $purchaseRequisition = $memo->purchaseRequisitions()->firstOrFail();
        abort_unless($this->canClassify($purchaseRequisition), 403);

        $validated = $request->validate([
            'procurement_category' => [
                'required',
                Rule::in(
                    config('ewams.modules.procurement.categories', [])
                ),
            ],
            'procurement_route' => [
                'required',
                Rule::in(['egp', 'outside_egp']),
            ],
            'procurement_method' => [
                'required',
                'string',
                'max:150',
            ],
            'procurement_decision_notes' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        $outsideMethods = [
            'Expression of Interest - first stage only',
            'Simplified Selection',
            'Electronic Reverse Auction',
            'Force Account',
            'Community Participation',
            'Government-to-Government',
            'Limited Bidding/Selection - urgency',
            'Purchase from another Procuring Entity',
            'Unique Requirement under ZPPA Circular No. 37 of 2025',
        ];

        $usesEgp = $validated['procurement_route'] === 'egp';
        if ($usesEgp) {
            abort_unless(
                $validated['procurement_method'] === 'e-GP Procurement',
                422,
                'Select the e-GP procurement method.'
            );
        } else {
            abort_unless(
                in_array(
                    $validated['procurement_method'],
                    $outsideMethods,
                    true
                ),
                422,
                'Select an off-system method authorized by ZPPA Circular No. 37 of 2025.'
            );
        }

        $purchaseRequisition->update([
            'procurement_type' => $validated['procurement_category'],
            'procurement_category' => $validated['procurement_category'],
            'procurement_method' => $validated['procurement_method'],
            'egp_required' => $usesEgp,
            'egp_status' => $usesEgp ? 'Awaiting e-GP Evaluation' : 'Not Required',
            'procurement_decision_notes' =>
                $validated['procurement_decision_notes'],
            'classified_by' => Auth::id(),
            'classified_at' => now(),
            'status' => $usesEgp
                ? 'Awaiting e-GP Evaluation'
                : 'Procurement Processing',
        ]);

        return back()->with(
            'success',
            $usesEgp
                ? 'Procurement classified and placed in Awaiting e-GP Evaluation.'
                : 'Procurement classified for an authorized off-system process.'
        );
    }

    public function completeEgpEvaluation(Memo $memo)
    {
        $purchaseRequisition = $memo->purchaseRequisitions()->firstOrFail();
        abort_unless($this->canClassify($purchaseRequisition), 403);
        abort_unless($purchaseRequisition->egp_required, 422);

        $purchaseRequisition->update([
            'egp_status' => 'Evaluation Completed',
            'status' => 'Procurement Processing',
        ]);

        return back()->with(
            'success',
            'e-GP evaluation marked complete. The CPO may now sign and approve.'
        );
    }

    public function storeDocument(Request $request, Memo $memo)
    {
        $purchaseRequisition = $memo->purchaseRequisitions()->firstOrFail();
        abort_unless(
            $this->canProcessProcurement($purchaseRequisition),
            403
        );

        $validated = $request->validate([
            'document_category' => [
                'required',
                Rule::in([
                    'quotation',
                    'invoice',
                    'contract',
                    'evaluation_report',
                    'egp_record',
                    'other_procurement_document',
                ]),
            ],
            'attachment' => [
                'required',
                'file',
                'max:10240',
                new AllowedAttachment(),
            ],
        ]);

        $file = $request->file('attachment');
        $path = $file->store('attachments/purchase-requisitions', 'public');

        Attachment::create([
            'module_type' => 'purchase_requisition',
            'module_id' => $purchaseRequisition->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $file->getClientMimeType(),
            'document_category' => $validated['document_category'],
            'file_size' => $file->getSize(),
            'uploaded_by' => Auth::id(),
            'is_mandatory' => false,
        ]);

        return back()->with('success', 'Procurement document uploaded.');
    }

    public function storePurchaseOrder(Request $request, Memo $memo)
    {
        $purchaseRequisition = $memo->purchaseRequisitions()
            ->with('latestPurchaseOrder')
            ->firstOrFail();
        abort_unless(
            $this->canProcessProcurement($purchaseRequisition),
            403
        );
        abort_if(
            $purchaseRequisition->egp_required
                && $purchaseRequisition->egp_status !== 'Evaluation Completed',
            422,
            'Complete the e-GP evaluation before preparing the Purchase Order.'
        );

        $validated = $request->validate([
            'supplier_id' => [
                'required',
                Rule::exists('suppliers', 'id')->where(
                    fn ($query) => $query
                        ->where('status', 'Active')
                        ->where('is_active', true)
                ),
            ],
            'po_amount' => ['required', 'numeric', 'min:0.01'],
            'preparation_notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $supplier = Supplier::findOrFail($validated['supplier_id']);
        abort_if(
            $supplier->expiry_date
                && $supplier->expiry_date->isPast(),
            422,
            'The selected supplier registration has expired.'
        );
        abort_if(
            empty($supplier->bank_account_name)
                || empty($supplier->bank_account_number)
                || empty($supplier->bank_name),
            422,
            'Complete the supplier bank name, account name and account number before preparing the Purchase Order.'
        );
        $validated['supplier_name'] = $supplier->supplier_name;

        $purchaseOrder = $purchaseRequisition->latestPurchaseOrder;

        if ($purchaseOrder) {
            abort_unless($purchaseOrder->status === 'draft', 422);
            $purchaseOrder->update($validated + [
                'prepared_by' => Auth::id(),
            ]);
        } else {
            $purchaseOrder = PurchaseOrder::create($validated + [
                'po_number' => $this->nextPurchaseOrderNumber(),
                'pr_id' => $purchaseRequisition->id,
                'prepared_by' => Auth::id(),
                'status' => 'draft',
            ]);
        }

        return back()->with(
            'success',
            'Purchase Order prepared by ' . Auth::user()->name . '.'
        );
    }

    public function storeItem(Request $request, Memo $memo)
    {
        $purchaseRequisition = $memo->purchaseRequisitions()->firstOrFail();
        abort_unless($this->canEdit($purchaseRequisition), 403);

        $validated = $request->validate([
            'item_description' => ['required', 'string', 'max:1000'],
            'specification' => ['nullable', 'string', 'max:2000'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit_of_measure' => ['required', 'string', 'max:50'],
            'estimated_unit_price' => ['required', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        $purchaseRequisition->items()->create($validated);
        $this->syncMemoTotal($purchaseRequisition);

        return back()->with('success', 'Purchase requisition item added.');
    }

    public function destroyItem(
        Memo $memo,
        PurchaseRequisitionItem $item
    ) {
        $purchaseRequisition = $memo->purchaseRequisitions()->firstOrFail();
        abort_unless($this->canEdit($purchaseRequisition), 403);
        abort_unless($item->pr_id === $purchaseRequisition->id, 404);

        $item->delete();
        $this->syncMemoTotal($purchaseRequisition);

        return back()->with('success', 'Purchase requisition item removed.');
    }

    public function print(Memo $memo)
    {
        $purchaseRequisition = $this->printData($memo);

        return view('purchase-requisitions.print', [
            'purchaseRequisition' => $purchaseRequisition,
            'pdfMode' => false,
            'autoPrint' => request()->boolean('print'),
        ]);
    }

    public function download(Memo $memo)
    {
        $purchaseRequisition = $this->printData($memo);

        return Pdf::loadView('purchase-requisitions.print', [
            'purchaseRequisition' => $purchaseRequisition,
            'pdfMode' => true,
            'autoPrint' => false,
        ])->setPaper('a4', 'portrait')->download(
            $purchaseRequisition->pr_number . '.pdf'
        );
    }

    public function printPurchaseOrder(Memo $memo)
    {
        $purchaseOrder = $this->purchaseOrderPrintData($memo);

        return view('purchase-orders.print', [
            'purchaseOrder' => $purchaseOrder,
            'pdfMode' => false,
            'autoPrint' => request()->boolean('print'),
        ]);
    }

    public function downloadPurchaseOrder(Memo $memo)
    {
        $purchaseOrder = $this->purchaseOrderPrintData($memo);

        return Pdf::loadView('purchase-orders.print', [
            'purchaseOrder' => $purchaseOrder,
            'pdfMode' => true,
            'autoPrint' => false,
        ])->setPaper('a4', 'portrait')->download(
            $purchaseOrder->po_number . '.pdf'
        );
    }

    public function submit(
        Memo $memo,
        WorkflowService $workflow
    ) {
        $purchaseRequisition = $memo->purchaseRequisitions()
            ->with('items')
            ->firstOrFail();

        abort_unless($this->canEdit($purchaseRequisition), 403);
        abort_unless(
            $purchaseRequisition->items->isNotEmpty(),
            422,
            'Add at least one item before submitting the purchase requisition.'
        );

        DB::transaction(function () use (
            $memo,
            $purchaseRequisition,
            $workflow
        ) {
            $purchaseRequisition->update([
                'status' => 'submitted',
                'submitted_at' => now(),
            ]);
            $memo->update([
                'estimated_amount' =>
                    $purchaseRequisition->fresh()->total_estimated_amount,
                'status' => 'Pending HOD',
            ]);
            $workflow->startMemoWorkflow($memo);
        });

        return redirect()
            ->route('memos.show', $memo)
            ->with(
                'success',
                'Purchase requisition submitted with the memo for HOD approval.'
            );
    }

    private function authorizeView(
        PurchaseRequisition $purchaseRequisition
    ): void {
        $user = auth()->user();

        abort_unless(
            $user->canViewAllTransactions()
            || $purchaseRequisition->requesting_officer_id === $user->id
            || (
                $user->canViewDepartmentTransactions()
                && $purchaseRequisition->department_id === $user->department_id
            ),
            403,
            'Unauthorized access.'
        );
    }

    private function canEdit(
        PurchaseRequisition $purchaseRequisition
    ): bool {
        $user = auth()->user();

        return (
            $purchaseRequisition->requesting_officer_id === $user->id
            || $user->isSystemAdmin()
        )
            && $purchaseRequisition->status === 'draft'
            && $purchaseRequisition->memo?->status === 'Draft'
            && ! $purchaseRequisition->memo?->approvalActions()->exists();
    }

    private function canClassify(
        PurchaseRequisition $purchaseRequisition
    ): bool {
        $user = auth()->user();
        $pending = $purchaseRequisition->memo?->currentPendingApproval;

        return (
            $user->hasEffectiveRole('Chief Procurement Officer')
            || $user->isSystemAdmin()
        )
            && $pending?->role_required === 'Chief Procurement Officer';
    }

    private function canProcessProcurement(
        PurchaseRequisition $purchaseRequisition
    ): bool {
        $user = auth()->user();
        $pending = $purchaseRequisition->memo?->currentPendingApproval;

        if ($user->isSystemAdmin()) {
            return true;
        }

        if (
            $pending?->role_required !== 'Chief Procurement Officer'
        ) {
            return false;
        }

        if ($user->hasEffectiveRole('Chief Procurement Officer')) {
            return true;
        }

        return $pending->taskDelegations()
            ->where('delegated_to', $user->id)
            ->whereIn('status', ['Active', 'Submitted'])
            ->exists();
    }

    private function canSubmitPurchaseOrderToAudit(
        PurchaseRequisition $purchaseRequisition
    ): bool {
        $user = auth()->user();
        $pending = $purchaseRequisition->memo?->currentPendingApproval;
        $purchaseOrder = $purchaseRequisition->latestPurchaseOrder;

        return $purchaseOrder
            && $purchaseOrder->status === 'draft'
            && ! empty($purchaseRequisition->procurement_category)
            && ! empty($purchaseRequisition->procurement_method)
            && (
                ! $purchaseRequisition->egp_required
                || $purchaseRequisition->egp_status === 'Evaluation Completed'
            )
            && $pending?->role_required === 'Chief Procurement Officer'
            && (
                $user->hasEffectiveRole('Chief Procurement Officer')
                || $user->isSystemAdmin()
            );
    }

    private function syncMemoTotal(
        PurchaseRequisition $purchaseRequisition
    ): void {
        $purchaseRequisition->refresh();
        $purchaseRequisition->memo?->update([
            'estimated_amount' =>
                $purchaseRequisition->total_estimated_amount,
        ]);
    }

    private function printData(Memo $memo): PurchaseRequisition
    {
        $purchaseRequisition = $memo->purchaseRequisitions()
            ->with([
                'items',
                'department',
                'user.role',
                'memo.requestingOfficer',
                'memo.budgetAllocations.budgetAllocation',
                'memo.approvalActions.actionUser',
            ])
            ->firstOrFail();

        $this->authorizeView($purchaseRequisition);

        return $purchaseRequisition;
    }

    private function nextPurchaseOrderNumber(): string
    {
        return sprintf(
            'PO-%s-%06d',
            now()->format('Y'),
            random_int(1, 999999)
        );
    }

    private function activeSuppliers()
    {
        return Supplier::with(['bank', 'bankBranch'])
            ->where('status', 'Active')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereNull('expiry_date')
                    ->orWhereDate('expiry_date', '>=', today());
            })
            ->orderBy('supplier_name')
            ->get();
    }

    private function purchaseOrderPrintData(Memo $memo): PurchaseOrder
    {
        $purchaseRequisition = $memo->purchaseRequisitions()->firstOrFail();
        $this->authorizeView($purchaseRequisition);

        return $purchaseRequisition->purchaseOrders()
            ->with([
                'supplier.bank',
                'supplier.bankBranch',
                'preparedBy',
                'purchaseRequisition.items',
                'purchaseRequisition.memo.approvalActions.actionUser',
            ])
            ->latest()
            ->firstOrFail();
    }
}
