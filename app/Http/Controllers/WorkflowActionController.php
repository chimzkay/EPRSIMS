<?php

namespace App\Http\Controllers;

use App\Models\ApprovalAction;
use App\Models\ActingAssignment;
use App\Models\Memo;
use App\Models\SystemNotification;
use App\Models\TaskDelegation;
use App\Models\User;
use App\Services\WorkflowService;
use App\Services\PublicNoticeSigningService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WorkflowActionController extends Controller
{
    private const SIGNING_ROLES = [
        'HOD',
        'Council Secretary',
        'Chief Procurement Officer',
        'Internal Auditor',
        'Director Finance',
        'Head of Stores',
    ];

    private function createNotification(
        $userId,
        $title,
        $message,
        $category = SystemNotification::CATEGORY_SYSTEM,
        $moduleType = null,
        $moduleId = null
    ) {
        SystemNotification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'category' => $category,
            'module_type' => $moduleType,
            'module_id' => $moduleId,
        ]);
    }

    public function approve(
        Request $request,
        Memo $memo,
        WorkflowService $workflow,
        PublicNoticeSigningService $publicNoticeSigning
    )
    {
        $currentAction = $this->currentPendingAction($memo);

        if (! $currentAction) {
            return back()->with('error', 'No pending approval action found.');
        }

        $this->authorizeAction($currentAction);
        $this->ensureProcessingIsSubmitted($currentAction);
        $isFinalFinanceStep = $this->isFinalFinanceStep(
            $memo,
            $currentAction
        );
        $requiresBankAccount = $this->isVoucherFinanceStep(
            $memo,
            $currentAction
        );

        $validated = $request->validate([
            'comment' => [
                Rule::requiredIf(
                    $currentAction->role_required === 'Director Finance'
                ),
                'nullable',
                'string',
                'max:1000',
            ],
            'council_bank_account_id' => [
                Rule::requiredIf(
                    $requiresBankAccount
                ),
                'nullable',
                'exists:council_bank_accounts,id',
            ],
            'signature_type' => [
                Rule::requiredIf(in_array(
                    $currentAction->role_required,
                    self::SIGNING_ROLES,
                    true
                )),
                'nullable',
                Rule::in(['system', 'drawn']),
            ],
            'signature_data' => ['nullable', 'string', 'max:2000000'],
        ]);

        if (
            ($validated['signature_type'] ?? null) === 'drawn'
            && ! str_starts_with(
                (string) ($validated['signature_data'] ?? ''),
                'data:image/png;base64,'
            )
        ) {
            throw ValidationException::withMessages([
                'signature_data' =>
                    'Draw your signature on the signature pad before approving.',
            ]);
        }

        if (
            $currentAction->role_required === 'Council Secretary'
            && $memo->memo_type === 'Public Notice'
            && ! $publicNoticeSigning->sourceAttachment($memo)
        ) {
            throw ValidationException::withMessages([
                'approval' =>
                    'A Public Notice must include an uploaded PDF before it can be signed and date-stamped.',
            ]);
        }

        if (
            $currentAction->role_required === 'HOD'
            && in_array(
                $memo->memo_type,
                config(
                    'ewams.modules.administrative_payments.claim_schedule_types',
                    []
                ),
                true
            )
        ) {
            if (! $memo->claimSchedule?->items()->exists()) {
                throw ValidationException::withMessages([
                    'approval' =>
                        'Add at least one officer claim before HOD approval.',
                ]);
            }
        }

        if (
            $currentAction->role_required === 'Chief Procurement Officer'
            && $memo->purchaseRequisitions()->exists()
        ) {
            $requisition = $memo->purchaseRequisitions()->first();

            if (
                empty($requisition->procurement_category)
                || empty($requisition->procurement_method)
            ) {
                throw ValidationException::withMessages([
                    'approval' =>
                        'Classify the purchase requisition, including its procurement method, before approving it.',
                ]);
            }

            if (
                $requisition->egp_required
                && $requisition->egp_status !== 'Evaluation Completed'
            ) {
                throw ValidationException::withMessages([
                    'approval' =>
                        'The requisition is awaiting e-GP evaluation. Complete and record the evaluation before CPO approval.',
                ]);
            }

            if (! $requisition->purchaseOrders()->exists()) {
                throw ValidationException::withMessages([
                    'approval' =>
                        'Prepare the Purchase Order before CPO approval.',
                ]);
            }

            foreach (['quotation', 'contract'] as $category) {
                if (
                    ! $requisition->attachments()
                        ->where('document_category', $category)
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'approval' => 'Attach at least one ' . $category
                            . ' before CPO approval.',
                    ]);
                }
            }
        }

        if ($currentAction->role_required === 'Accounts Officer') {
            if (
                ! $memo->attachments()
                    ->where('document_category', 'payment_voucher')
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'approval' =>
                        'Create the payment voucher in Gramosi and attach it before submitting to Director Finance.',
                ]);
            }
        }

        $currentAction->update([
            'decision' => 'Approved',
            'status' => 'Approved',
            'user_id' => Auth::id(),
            'action_time' => now(),
            'comment' => $validated['comment'] ?? 'Approved',
            'signature_type' => $validated['signature_type'] ?? null,
            'signature_data' => ($validated['signature_type'] ?? null) === 'drawn'
                ? $validated['signature_data']
                : (
                    Auth::user()->signature_data
                    ?: User::dummySignatureData(Auth::user()->name)
                ),
            'stamp_applied_at' =>
                $currentAction->role_required === 'Council Secretary'
                    ? now()
                    : null,
        ]);
        $currentAction->load('actionUser');

        if (
            $currentAction->role_required === 'Chief Procurement Officer'
            && $memo->purchaseRequisitions()->exists()
        ) {
            $requisition = $memo->purchaseRequisitions()->first();
            $requisition->latestPurchaseOrder?->update([
                'status' => 'submitted_to_audit',
                'issued_at' => now(),
            ]);
            $requisition->update(['status' => 'pending_audit']);
        }

        if (
            $currentAction->role_required === 'Internal Auditor'
            && $memo->purchaseRequisitions()->exists()
        ) {
            $requisition = $memo->purchaseRequisitions()->first();
            $requisition->latestPurchaseOrder?->update([
                'status' => 'pre_audited',
            ]);
            $requisition->update(['status' => 'pre_audited']);
        }

        if (
            $currentAction->role_required === 'Council Secretary'
            && $memo->memo_type === 'Public Notice'
        ) {
            $publicNoticeSigning->sign($memo, $currentAction);
        }

        if ($requiresBankAccount) {
            $memo->update([
                'selected_council_bank_account_id' =>
                    $validated['council_bank_account_id'],
                'funds_status' => 'Available for Voucher',
                'finance_comment' => $validated['comment'],
            ]);
        }

        if ($isFinalFinanceStep) {
            $memo->update([
                'funds_status' => 'Payment Processed',
                'finance_comment' => $validated['comment'],
            ]);

            $purchaseOrder = $memo->purchaseRequisitions()
                ->with('latestPurchaseOrder')
                ->first()
                ?->latestPurchaseOrder;
            $category = $memo->purchaseRequisitions()
                ->value('procurement_category');

            if (
                $purchaseOrder
                && in_array($category, [
                    'Goods',
                    'Meals and Refreshments',
                    'Stationery',
                    'Fuel Requisition',
                ], true)
            ) {
                $purchaseOrder->update([
                    'status' => 'payment_processed',
                    'stores_status' => 'pending',
                    'forwarded_to_stores_at' => now(),
                ]);

                $storesUser = $this->roleRecipient(
                    'Stores Officer',
                    $memo
                ) ?: $this->roleRecipient('Head of Stores', $memo);

                if ($storesUser) {
                    $this->createNotification(
                        $storesUser,
                        'Paid Purchase Order Ready for Stores',
                        'Purchase Order ' . $purchaseOrder->po_number
                            . ' has been paid and requires Stores processing.',
                        SystemNotification::CATEGORY_APPROVAL,
                        'memo',
                        $memo->id
                    );
                }
            }
        }

        TaskDelegation::where('approval_action_id', $currentAction->id)
            ->whereIn('status', ['Active', 'Submitted'])
            ->update(['status' => 'Completed']);

        $nextAction = $workflow->advanceMemo($memo, $currentAction);

        if ($nextAction) {
            $assignedUserId = $this->getActingOfficer($nextAction->role_required);

            if ($assignedUserId) {
                $nextAction->update(['assigned_to' => $assignedUserId]);
            }

            $memo->update([
                'status' => 'Pending ' . $nextAction->role_required,
            ]);

            $recipient = $assignedUserId ?: $this->roleRecipient(
                $nextAction->role_required,
                $memo
            );

            if ($recipient) {
                $isPurchaseOrderAudit =
                    $nextAction->role_required === 'Internal Auditor'
                    && $memo->purchaseRequisitions()
                        ->whereHas('purchaseOrders')
                        ->exists();

                $this->createNotification(
                    $recipient,
                    $isPurchaseOrderAudit
                        ? 'Purchase Order Pre-Audit Required'
                        : 'New Memo Approval',
                    $isPurchaseOrderAudit
                        ? 'Purchase Order for memo '
                            . $memo->memo_number
                            . ' has been submitted for pre-audit.'
                        : 'Memo ' . $memo->memo_number
                            . ' requires your approval.',
                    SystemNotification::CATEGORY_APPROVAL,
                    'memo',
                    $memo->id
                );
            }

            return back()->with(
                'success',
                'Memo approved and forwarded to ' . $nextAction->role_required . '.'
            );
        }

        $completionLabel = $workflow->completionLabel($memo);

        if ($memo->fuelRequisition) {
            $memo->fuelRequisition->update(['status' => 'approved']);
        }

        if ($memo->allowancePayments()->get()->contains(
            fn ($allowance) => $allowance->requiresRetirement()
        )) {
            $completionLabel = 'Awaiting Retirement';
        }

        $memo->update(['status' => $completionLabel]);

        if ($memo->requesting_officer_id) {
            $this->createNotification(
                $memo->requesting_officer_id,
                'Workflow ' . $completionLabel,
                'Memo ' . $memo->memo_number . ' is now ' . strtolower($completionLabel) . '.',
                SystemNotification::CATEGORY_APPROVAL,
                'memo',
                $memo->id
            );
        }

        return back()->with('success', 'Workflow completed successfully.');
    }

    private function isFinalFinanceStep(
        Memo $memo,
        ApprovalAction $currentAction
    ): bool {
        if ($currentAction->role_required !== 'Director Finance') {
            return false;
        }

        return $memo->approvalActions()
            ->where('step_order', '<', $currentAction->step_order)
            ->where('role_required', 'Accounts Officer')
            ->whereIn('status', ['Approved', 'Completed'])
            ->exists();
    }

    private function isVoucherFinanceStep(
        Memo $memo,
        ApprovalAction $currentAction
    ): bool {
        if ($currentAction->role_required !== 'Director Finance') {
            return false;
        }

        return $memo->approvalActions()
            ->where('step_order', '>', $currentAction->step_order)
            ->orderBy('step_order')
            ->value('role_required') === 'Accounts Officer';
    }

    public function pendingFunds(Request $request, Memo $memo)
    {
        $currentAction = $this->currentPendingAction($memo);
        abort_unless($currentAction, 404);
        $this->authorizeAction($currentAction);
        $this->ensureProcessingIsSubmitted($currentAction);
        abort_unless(
            $currentAction->role_required === 'Director Finance',
            403
        );

        $validated = $request->validate([
            'comment' => ['required', 'string', 'max:1000'],
            'council_bank_account_id' => [
                'nullable',
                'exists:council_bank_accounts,id',
            ],
        ]);

        $currentAction->update([
            'comment' => 'Pending funds: ' . $validated['comment'],
        ]);
        $memo->update([
            'selected_council_bank_account_id' =>
                $validated['council_bank_account_id'] ?? null,
            'funds_status' => 'Pending Funds',
            'finance_comment' => $validated['comment'],
            'status' => 'Pending Funds - Director Finance',
        ]);

        return back()->with(
            'success',
            'Memo retained by Director Finance pending availability of funds.'
        );
    }

    public function reject(Request $request, Memo $memo)
    {
        $validated = $request->validate([
            'comment' => ['required', 'string', 'max:1000'],
        ]);
        $currentAction = $this->currentPendingAction($memo);
        abort_unless($currentAction, 404);
        $this->authorizeAction($currentAction);
        $this->ensureProcessingIsSubmitted($currentAction);

        $currentAction->update([
            'decision' => 'Rejected',
            'status' => 'Rejected',
            'user_id' => Auth::id(),
            'action_time' => now(),
            'comment' => $validated['comment'],
        ]);
        TaskDelegation::where('approval_action_id', $currentAction->id)
            ->whereIn('status', ['Active', 'Submitted'])
            ->update(['status' => 'Completed']);
        ApprovalAction::where('module_type', 'memo')
            ->where('module_id', $memo->id)
            ->where('status', 'Waiting')
            ->update([
                'status' => 'Cancelled',
                'decision' => 'Cancelled after rejection',
            ]);
        $memo->update(['status' => 'Rejected']);
        $memo->fuelRequisition?->update(['status' => 'rejected']);

        if ($memo->requesting_officer_id) {
            $this->createNotification(
                $memo->requesting_officer_id,
                'Memo Rejected',
                'Memo ' . $memo->memo_number . ' was rejected: '
                    . $validated['comment'],
                SystemNotification::CATEGORY_RETURN,
                'memo',
                $memo->id
            );
        }

        return back()->with('success', 'Memo rejected with comment.');
    }

    public function returnMemo(Request $request, Memo $memo)
    {
        $request->validate([
            'return_to_role' => 'required|string|max:100',
            'comment' => 'required|string|max:1000',
        ]);

        $currentAction = $this->currentPendingAction($memo);

        if (! $currentAction) {
            return back()->with('error', 'No pending approval action found.');
        }

        $this->authorizeAction($currentAction);
        $this->ensureProcessingIsSubmitted($currentAction);

        $currentAction->update([
            'decision' => 'Returned',
            'status' => 'Returned',
            'user_id' => Auth::id(),
            'action_time' => now(),
            'comment' => 'Returned to ' . $request->return_to_role . ': ' . $request->comment,
        ]);

        TaskDelegation::where('approval_action_id', $currentAction->id)
            ->whereIn('status', ['Active', 'Submitted'])
            ->update(['status' => 'Completed']);

        ApprovalAction::where('module_type', 'memo')
            ->where('module_id', $memo->id)
            ->where('status', 'Waiting')
            ->update([
                'status' => 'Cancelled',
                'decision' => 'Superseded by return',
            ]);

        ApprovalAction::create([
            'module_type' => 'memo',
            'module_id' => $memo->id,
            'step_order' => $currentAction->step_order + 1,
            'role_required' => $request->return_to_role,
            'assigned_to' => null,
            'user_id' => null,
            'decision' => null,
            'status' => 'Pending',
            'comment' => null,
        ]);

        $memo->update([
            'status' => 'Returned to ' . $request->return_to_role,
        ]);
        $memo->fuelRequisition?->update(['status' => 'returned']);

        if ($memo->requesting_officer_id) {
            $this->createNotification(
                $memo->requesting_officer_id,
                'Memo Returned',
                'Memo ' . $memo->memo_number . ' was returned with remarks and requires correction.',
                SystemNotification::CATEGORY_RETURN,
                'memo',
                $memo->id
            );
        }

        return back()->with(
            'success',
            'Memo returned to ' . $request->return_to_role . ' successfully.'
        );
    }

    public function resubmit(Memo $memo, WorkflowService $workflow)
    {
        abort_unless(
            $memo->requesting_officer_id === Auth::id()
                && str_starts_with($memo->status, 'Returned'),
            403
        );

        $actions = $workflow->restartMemoWorkflow($memo);
        $pending = $actions->firstWhere('status', 'Pending');
        $role = $pending?->role_required;

        $memo->update([
            'status' => $role
                ? 'Pending ' . $role
                : $workflow->completionLabel($memo),
        ]);
        $memo->fuelRequisition?->update(['status' => 'pending_approval']);

        $recipient = $role ? $this->roleRecipient($role, $memo) : null;

        if ($recipient) {
            $this->createNotification(
                $recipient,
                'Memo Resubmitted',
                'Memo ' . $memo->memo_number
                    . ' has been resubmitted and requires '
                    . $role . ' approval.',
                SystemNotification::CATEGORY_RESUBMISSION,
                'memo',
                $memo->id
            );
        }

        return back()->with(
            'success',
            'Memo resubmitted successfully.'
        );
    }

    public function delegate(Request $request, Memo $memo)
    {
        $validated = $request->validate([
            'delegated_to' => ['required', 'exists:users,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $currentAction = $this->currentPendingAction($memo);

        if (! $currentAction) {
            return back()->with('error', 'No pending approval action found.');
        }

        $this->authorizeAction($currentAction);
        abort_unless(Auth::user()->canAssignTasks(), 403);
        abort_if((int) $validated['delegated_to'] === Auth::id(), 422);

        $delegate = User::with('role')->findOrFail($validated['delegated_to']);
        abort_unless(
            Auth::user()->canDelegateApprovalTo($currentAction, $delegate),
            422,
            'Select an eligible processing officer for this approval role.'
        );

        TaskDelegation::where('approval_action_id', $currentAction->id)
            ->where('status', 'Active')
            ->update([
                'status' => 'Revoked',
                'revoked_at' => now(),
            ]);

        TaskDelegation::create([
            'approval_action_id' => $currentAction->id,
            'delegated_by' => Auth::id(),
            'delegated_to' => $validated['delegated_to'],
            'reason' => $validated['reason'],
            'status' => 'Active',
        ]);

        $currentAction->update([
            'comment' => 'Processing assigned by ' . Auth::user()->name . ': '
                . $validated['reason'],
        ]);

        $this->createNotification(
            $validated['delegated_to'],
            'Processing Task Assigned',
            'Memo ' . $memo->memo_number
                . ' requires processing and submission back to '
                . Auth::user()->name . '.',
            SystemNotification::CATEGORY_APPROVAL,
            'memo',
            $memo->id
        );

        return back()->with(
            'success',
            'Processing task assigned. Approval authority remains with you.'
        );
    }

    public function submitProcessing(Request $request, Memo $memo)
    {
        $validated = $request->validate([
            'submission_comment' => ['required', 'string', 'max:2000'],
        ]);

        $currentAction = $this->currentPendingAction($memo);
        abort_unless($currentAction, 404);

        $delegation = TaskDelegation::where(
            'approval_action_id',
            $currentAction->id
        )
            ->where('delegated_to', Auth::id())
            ->where('status', 'Active')
            ->latest('id')
            ->first();

        abort_unless(
            $delegation,
            403,
            'You do not have an active processing assignment for this memo.'
        );

        $delegation->update([
            'status' => 'Submitted',
            'submission_comment' => $validated['submission_comment'],
            'submitted_at' => now(),
        ]);

        $currentAction->update([
            'comment' => 'Processing submitted by ' . Auth::user()->name
                . ': ' . $validated['submission_comment'],
        ]);

        $this->createNotification(
            $delegation->delegated_by,
            'Processing Submitted for Approval',
            'Memo ' . $memo->memo_number
                . ' has been processed by ' . Auth::user()->name
                . ' and is ready for your review, signature, and approval.',
            SystemNotification::CATEGORY_APPROVAL,
            'memo',
            $memo->id
        );

        return back()->with(
            'success',
            'Processing submitted to the assigning head for approval.'
        );
    }

    private function getActingOfficer($roleName)
    {
        $assignment = ActingAssignment::where('role_name', $roleName)
            ->activeNow()
            ->first();

        return $assignment?->acting_user_id;
    }

    private function roleRecipient(string $roleName, Memo $memo): ?int
    {
        return User::whereHas('role', function ($query) use ($roleName) {
            $query->where('name', $roleName);
        })
            ->when($roleName === 'HOD' && $memo->department_id, function ($query) use ($memo) {
                $query->where('department_id', $memo->department_id);
            })
            ->where('is_approved', true)
            ->value('id');
    }

    private function currentPendingAction(Memo $memo): ?ApprovalAction
    {
        return ApprovalAction::where('module_type', 'memo')
            ->where('module_id', $memo->id)
            ->where('status', 'Pending')
            ->orderBy('step_order')
            ->first();
    }

    private function authorizeAction(ApprovalAction $action): void
    {
        $user = Auth::user();

        $canAct = $action->assigned_to
            ? $action->assigned_to === $user->id
            : $user->hasEffectiveRole($action->role_required);

        abort_unless($canAct || $user->isSystemAdmin(), 403);
    }

    private function ensureProcessingIsSubmitted(
        ApprovalAction $action
    ): void {
        abort_if(
            TaskDelegation::where('approval_action_id', $action->id)
                ->where('status', 'Active')
                ->exists(),
            422,
            'The assigned officer must submit the processing task before this approval can be completed.'
        );
    }
}
