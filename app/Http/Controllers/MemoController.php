<?php

namespace App\Http\Controllers;

use App\Models\CouncilBankAccount;
use App\Models\FuelRequisition;
use App\Models\Memo;
use App\Models\PaymentSchedule;
use App\Models\PurchaseRequisition;
use App\Models\SystemNotification;
use App\Models\TaskDelegation;
use App\Services\WorkflowService;
use App\Services\PublicNoticeSigningService;
use App\Rules\AllowedAttachment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class MemoController extends Controller
{
    public function create()
    {
        $user = auth()->user();
        abort_unless(
            $user->hasEffectiveRole('Requesting Officer') || $user->isSystemAdmin(),
            403
        );

        $modules = collect(config('ewams.modules'))
            ->filter(fn ($module) => ! empty($module['memo_types']))
            ->map(fn ($module, $key) => [
                'key' => $key,
                'name' => $module['name'],
                'memo_types' => $module['memo_types'],
                'type_details' => $module['type_details'] ?? [],
                'input_methods' => $module['input_methods'] ?? [],
                'artifact' => $module['artifact'] ?? 'memo',
            ])
            ->values();

        return view('memos.create', compact('modules'));
    }

    public function store(Request $request, WorkflowService $workflow)
    {
        $user = $request->user();
        abort_unless(
            $user->hasEffectiveRole('Requesting Officer') || $user->isSystemAdmin(),
            403
        );

        $validated = $request->validate([
            'submission_intent' => [
                'required',
                Rule::in(['draft', 'submit']),
            ],
            'module_key' => ['required', Rule::in(array_keys(config('ewams.modules')))],
            'memo_type' => ['required', 'string', 'max:150'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'attachments' => ['nullable', 'array', 'max:10'],
            'attachments.*' => [
                'file',
                'max:10240',
                new AllowedAttachment([
                    'pdf',
                    'doc',
                    'docx',
                    'xls',
                    'xlsx',
                    'jpg',
                    'jpeg',
                    'png',
                ]),
            ],
            'invitation_letter' => [
                'nullable',
                'file',
                'max:10240',
                new AllowedAttachment([
                    'pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png',
                ]),
            ],
            'administrative_memo' => [
                'nullable',
                'file',
                'max:10240',
                new AllowedAttachment([
                    'pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png',
                ]),
            ],
            'implementation_plan' => [
                'nullable',
                'file',
                'max:10240',
                new AllowedAttachment([
                    'pdf', 'doc', 'docx', 'xls', 'xlsx',
                    'jpg', 'jpeg', 'png',
                ]),
            ],
            'invoice' => $this->optionalAdministrativeDocumentRules(),
            'salary_schedule' => $this->optionalAdministrativeDocumentRules(),
            'nhima_schedule' => $this->optionalAdministrativeDocumentRules(),
            'zra_schedule' => $this->optionalAdministrativeDocumentRules(),
            'madison_funeral_schedule' =>
                $this->optionalAdministrativeDocumentRules(),
            'napsa_schedule' => $this->optionalAdministrativeDocumentRules(),
            'payment_schedule_document' =>
                $this->optionalAdministrativeDocumentRules(),
            'service_level_agreement' =>
                $this->optionalAdministrativeDocumentRules(false),
            'administrative_contract' =>
                $this->optionalAdministrativeDocumentRules(false),
            'fuel_activity' => ['nullable', 'string', 'max:255'],
            'fuel_source' => [
                'nullable',
                Rule::in(['Stores Office', 'Fueling Station']),
            ],
            'fuel_driver' => ['nullable', 'string', 'max:150'],
            'fuel_vehicle_registration' => ['nullable', 'string', 'max:100'],
            'fuel_type' => [
                'nullable',
                Rule::in(['Diesel', 'Petrol', 'Lubricant', 'Other']),
            ],
            'fuel_litres' => ['nullable', 'numeric', 'min:0.01', 'max:999999.99'],
            'fuel_request_date' => ['nullable', 'date'],
        ]);

        $module = config('ewams.modules.' . $validated['module_key']);
        abort_unless(
            in_array($validated['memo_type'], $module['memo_types'] ?? [], true),
            422,
            'The selected memo type does not belong to this module.'
        );
        if (($module['artifact'] ?? null) === 'fuel_drawing') {
            foreach ([
                'fuel_activity',
                'fuel_source',
                'fuel_driver',
                'fuel_vehicle_registration',
                'fuel_type',
                'fuel_litres',
                'fuel_request_date',
            ] as $field) {
                abort_if(
                    blank($validated[$field] ?? null),
                    422,
                    'Complete all Fuel Drawing details before saving the memo.'
                );
            }
        }
        if ($validated['memo_type'] === 'Public Notice') {
            $hasPdf = collect($request->file('attachments', []))
                ->contains(fn ($file) =>
                    mb_strtolower($file->getClientOriginalExtension()) === 'pdf');

            abort_unless(
                $hasPdf,
                422,
                'Upload the Public Notice as a PDF so the Council Secretary can sign and date-stamp the original document.'
            );
        }

        $validated['estimated_amount'] = 0;
        $validated['budget_line'] = null;
        $validated['budget_allocations'] = [];

        if (($module['artifact'] ?? null) === 'purchase_requisition') {
            abort_if(
                ! $user->department_id,
                422,
                'Your account must be assigned to a department before creating a purchase requisition.'
            );
        }

        $storedPaths = [];
        $isDraft = $validated['submission_intent'] === 'draft';
        $requiresRequisitionItems =
            ($module['artifact'] ?? null) === 'purchase_requisition';
        $purchaseRequisition = null;

        try {
            $memo = DB::transaction(function () use (
                $validated,
                $module,
                $user,
                $workflow,
                $request,
                $isDraft,
                $requiresRequisitionItems,
                &$purchaseRequisition,
                &$storedPaths
            ) {
            $memo = Memo::create([
                'memo_number' => $this->nextNumber('MEM'),
                'department_id' => $user->department_id,
                'requesting_officer_id' => $user->id,
                'path_type' => strtoupper($validated['module_key']),
                'memo_type' => $validated['memo_type'],
                'subject' => $validated['subject'],
                'estimated_amount' => $validated['estimated_amount'] ?? 0,
                'status' => 'Draft',
                'description' => $validated['description'],
                'budget_line' => $validated['budget_line'] ?? null,
            ]);

            if (($module['artifact'] ?? null) === 'fuel_drawing') {
                $fuelRequisition = FuelRequisition::create([
                    'memo_id' => $memo->id,
                    'fuel_req_number' => $this->nextNumber('FDR'),
                    'department_id' => $user->department_id,
                    'driver_name' => $validated['fuel_driver'],
                    'vehicle_registration' =>
                        $validated['fuel_vehicle_registration'],
                    'source_location' => $validated['fuel_source'],
                    'purpose' => $validated['fuel_activity'],
                    'request_date' => $validated['fuel_request_date'],
                    'status' => $isDraft ? 'draft' : 'pending_approval',
                ]);
                $fuelRequisition->items()->create([
                    'fuel_type' => $validated['fuel_type'],
                    'liters' => $validated['fuel_litres'],
                ]);
            }

            foreach ($request->file('attachments', []) as $file) {
                $path = $file->store('attachments/memos', 'public');
                $storedPaths[] = $path;
                $memo->attachments()->create([
                    'module_type' => 'memo',
                    'module_id' => $memo->id,
                    'file_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'file_type' => $file->getClientMimeType(),
                    'document_category' => 'supporting_document',
                    'file_size' => $file->getSize(),
                    'uploaded_by' => $user->id,
                    'is_mandatory' => false,
                ]);
            }

            if ($validated['module_key'] === 'administrative_payments') {
                foreach ([
                    'invitation_letter' => false,
                    'administrative_memo' => false,
                    'implementation_plan' => false,
                    'invoice' => false,
                    'salary_schedule' => false,
                    'nhima_schedule' => false,
                    'zra_schedule' => false,
                    'madison_funeral_schedule' => false,
                    'napsa_schedule' => false,
                    'payment_schedule_document' => false,
                    'service_level_agreement' => false,
                    'administrative_contract' => false,
                ] as $field => $mandatory) {
                    $file = $request->file($field);

                    if (! $file) {
                        continue;
                    }

                    $path = $file->store('attachments/memos', 'public');
                    $storedPaths[] = $path;
                    $memo->attachments()->create([
                        'module_type' => 'memo',
                        'module_id' => $memo->id,
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'file_type' => $file->getClientMimeType(),
                        'document_category' => $field,
                        'file_size' => $file->getSize(),
                        'uploaded_by' => $user->id,
                        'is_mandatory' => $mandatory,
                    ]);
                }
            }

            if (($module['artifact'] ?? null) === 'payment_schedule') {
                PaymentSchedule::create([
                    'schedule_number' => $this->nextNumber('PS'),
                    'memo_id' => $memo->id,
                    'payment_type' => $validated['memo_type'],
                    'input_method' => $this->inputMethodFor($module, $validated['memo_type']),
                    'total_amount' => $validated['estimated_amount'] ?? 0,
                    'notes' => $validated['description'],
                ]);

            }

            if (($module['artifact'] ?? null) === 'purchase_requisition') {
                $purchaseRequisition = PurchaseRequisition::create([
                    'pr_number' => $this->nextNumber('PR'),
                    'memo_id' => $memo->id,
                    'department_id' => $user->department_id,
                    'requesting_officer_id' => $user->id,
                    'procurement_type' => 'Pending Procurement Classification',
                    'justification' => $validated['description'],
                    'budget_line' => $validated['budget_line'] ?? null,
                    'status' => 'draft',
                ]);
            }

            if (! $isDraft && ! $requiresRequisitionItems) {
                $actions = $workflow->startMemoWorkflow($memo);
                $pending = $actions->firstWhere('status', 'Pending');
                $memo->update([
                    'status' => $pending
                        ? 'Pending ' . $pending->role_required
                        : $workflow->completionLabel($memo),
                ]);
            }

            return $memo;
            });
        } catch (\Throwable $exception) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }

            throw $exception;
        }

        if ($purchaseRequisition && ! $isDraft) {
            return redirect()
                ->route('memos.requisitions.show', $memo)
                ->with(
                    'success',
                    'Memo created. Add the purchase requisition items, then submit it for HOD approval.'
                );
        }

        return redirect()
            ->route($isDraft ? 'dashboard' : 'memos.show', $isDraft ? [] : $memo)
            ->with(
                'success',
                $isDraft
                    ? 'Memo saved as a draft.'
                    : 'Memo and required supporting record created successfully.'
            );
    }

    private function optionalAdministrativeDocumentRules(
        bool $allowExcel = true
    ): array
    {
        $extensions = ['pdf', 'doc', 'docx'];

        if ($allowExcel) {
            array_push($extensions, 'xls', 'xlsx');
        }

        array_push($extensions, 'jpg', 'jpeg', 'png');

        return [
            'nullable',
            'file',
            'max:10240',
            new AllowedAttachment($extensions),
        ];
    }

    public function submitDraft(
        Request $request,
        Memo $memo,
        WorkflowService $workflow
    ) {
        abort_unless(
            $memo->requesting_officer_id === $request->user()->id
                && $memo->status === 'Draft'
                && ! $memo->approvalActions()->exists(),
            403,
            'Only the requesting officer can submit this draft.'
        );

        abort_if(
            $memo->purchaseRequisitions()->exists(),
            422,
            'Complete and submit the purchase requisition from its workspace.'
        );

        DB::transaction(function () use ($memo, $workflow) {
            $actions = $workflow->startMemoWorkflow($memo);
            $pending = $actions->firstWhere('status', 'Pending');
            $memo->update([
                'status' => $pending
                    ? 'Pending ' . $pending->role_required
                    : $workflow->completionLabel($memo),
            ]);
            $memo->fuelRequisition?->update(['status' => 'pending_approval']);
        });

        return redirect()
            ->route('memos.show', $memo)
            ->with('success', 'Draft submitted to the approval workflow.');
    }

    public function destroy(Request $request, Memo $memo)
    {
        abort_unless(
            $memo->canBeDeletedBy($request->user()),
            403,
            'Only the requesting officer can delete this memo before approval.'
        );

        abort_if(
            $memo->purchaseRequisitions()
                ->whereHas('purchaseOrders')
                ->exists(),
            422,
            'This memo cannot be deleted because procurement processing has already started.'
        );

        $storedPaths = collect();

        DB::transaction(function () use ($memo, &$storedPaths) {
            $approvalActionIds = $memo->approvalActions()->pluck('id');
            $purchaseRequisitionIds = $memo->purchaseRequisitions()
                ->pluck('id');

            $storedPaths = \App\Models\Attachment::where(function ($query) use (
                $memo,
                $purchaseRequisitionIds
            ) {
                $query->where(function ($memoAttachments) use ($memo) {
                    $memoAttachments
                        ->where('module_type', 'memo')
                        ->where('module_id', $memo->id);
                })->orWhere(function ($requisitionAttachments) use (
                    $purchaseRequisitionIds
                ) {
                    $requisitionAttachments
                        ->where('module_type', 'purchase_requisition')
                        ->whereIn('module_id', $purchaseRequisitionIds);
                });
            })->pluck('file_path');

            TaskDelegation::whereIn(
                'approval_action_id',
                $approvalActionIds
            )->delete();

            $memo->approvalActions()->delete();

            SystemNotification::where('module_type', 'memo')
                ->where('module_id', $memo->id)
                ->delete();

            \App\Models\Attachment::where(function ($query) use (
                $memo,
                $purchaseRequisitionIds
            ) {
                $query->where(function ($memoAttachments) use ($memo) {
                    $memoAttachments
                        ->where('module_type', 'memo')
                        ->where('module_id', $memo->id);
                })->orWhere(function ($requisitionAttachments) use (
                    $purchaseRequisitionIds
                ) {
                    $requisitionAttachments
                        ->where('module_type', 'purchase_requisition')
                        ->whereIn('module_id', $purchaseRequisitionIds);
                });
            })->delete();

            DB::table('purchase_requisition_items')
                ->whereIn('pr_id', $purchaseRequisitionIds)
                ->delete();
            DB::table('pr_quotations')
                ->whereIn('pr_id', $purchaseRequisitionIds)
                ->delete();
            $memo->purchaseRequisitions()->delete();

            $memo->delete();
        });

        foreach ($storedPaths as $path) {
            Storage::disk('public')->delete($path);
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Memo deleted successfully.');
    }

    /**
     * Display governed memo listing
     */
    public function index()
    {
        $user = auth()->user();

        $assignedMemoIds = \App\Models\ApprovalAction::where('module_type', 'memo')
            ->where('status', 'Pending')
            ->where('assigned_to', $user->id)
            ->pluck('module_id');
        $processingMemoIds = \App\Models\TaskDelegation::where(
            'delegated_to',
            $user->id
        )
            ->whereIn('status', ['Active', 'Submitted'])
            ->whereHas('approvalAction', fn ($query) =>
                $query->where('module_type', 'memo')
                    ->where('status', 'Pending'))
            ->with('approvalAction:id,module_id')
            ->get()
            ->pluck('approvalAction.module_id');
        $assignedMemoIds = $assignedMemoIds
            ->merge($processingMemoIds)
            ->unique();

        // Executive, Auditor, ICT
        if ($user->canViewAllTransactions()) {

            $memos = Memo::latest()->get();

        }

        // HOD / Department visibility
        elseif ($user->canViewDepartmentTransactions()) {

            $memos = Memo::where(function ($query) use ($user, $assignedMemoIds) {
                $query->where('department_id', $user->department_id)
                    ->orWhereIn('id', $assignedMemoIds);
            })->latest()->get();

        }

        // Own memos only
        else {

            $memos = Memo::where(function ($query) use ($user, $assignedMemoIds) {
                $query->where('requesting_officer_id', $user->id)
                    ->orWhereIn('id', $assignedMemoIds);
            })->latest()->get();

        }

        return view(
            'memos.index',
            compact('memos')
        );
    }

    /**
     * Display a single memo
     */
    public function show($id)
    {
        $memo = Memo::with([
            'department',
            'requestingOfficer',
            'allowancePayments.division',
            'approvalActions.assignedUser',
            'approvalActions.actionUser',
            'budgetAllocations.budgetAllocation',
            'purchaseRequisitions.items',
            'purchaseRequisitions.latestPurchaseOrder',
            'selectedCouncilBankAccount.bank',
            'fuelRequisition.items',
            'claimSchedule.items',
        ])->findOrFail($id);

        $user = auth()->user();
        $currentAction = $memo->approvalActions
            ->firstWhere('status', 'Pending');
        $processingDelegation = $currentAction
            ? $currentAction->taskDelegations()
                ->with(['delegatedBy.role', 'delegatedTo.role'])
                ->whereIn('status', ['Active', 'Submitted'])
                ->latest('id')
                ->first()
            : null;
        $activeProcessingDelegation = $processingDelegation?->status === 'Active'
            ? $processingDelegation
            : null;
        $canProcess = $activeProcessingDelegation?->delegated_to === $user->id;
        $isAssigned = $currentAction?->assigned_to === $user->id;
        $canAct = $currentAction
            && (
                $isAssigned
                || (
                    ! $currentAction->assigned_to
                    && $user->hasEffectiveRole($currentAction->role_required)
                )
                || $user->isSystemAdmin()
            );
        $canApprove = $canAct && ! $activeProcessingDelegation;

        $canView = $user->canViewAllTransactions()
            || $isAssigned
            || $canProcess
            || $processingDelegation?->delegated_to === $user->id
            || (
                $user->canViewDepartmentTransactions()
                && $memo->department_id === $user->department_id
            )
            || $memo->requesting_officer_id === $user->id;

        abort_unless($canView, 403, 'Unauthorized access.');

        $delegateUsers = collect();
        $retirementRequired = $memo->allowancePayments->contains(
            fn ($allowance) => $allowance->requiresRetirement()
        );
        $councilBankAccounts = CouncilBankAccount::with('bank')
            ->where('is_active', true)
            ->orderBy('account_name')
            ->get();

        $delegateRoles = $currentAction
            ? $user->processingDelegateRolesFor($currentAction->role_required)
            : [];

        if (
            $canAct
            && $currentAction
            && $user->canDelegateProcessingFor($currentAction->role_required)
        ) {
            $delegateQuery = \App\Models\User::where('id', '!=', $user->id)
                ->where('is_approved', true);

            if (
                ! $user->canDelegateToAnyOfficerFor(
                    $currentAction->role_required
                )
            ) {
                $delegateQuery->whereHas('role', fn ($query) =>
                    $query->whereIn('name', $delegateRoles));
            }

            if (
                $user->requiresDepartmentUnitDelegation(
                    $currentAction->role_required
                )
            ) {
                if ($user->department_unit_id) {
                    $delegateQuery->where(
                        'department_unit_id',
                        $user->department_unit_id
                    );
                } elseif ($user->department_id) {
                    $delegateQuery->where(
                        'department_id',
                        $user->department_id
                    );
                }
            }

            $delegateUsers = $delegateQuery
                ->with(['role', 'departmentUnit'])
                ->orderBy('name')
                ->get();
        }

        return view('memos.show', compact(
            'memo',
            'currentAction',
            'canAct',
            'canApprove',
            'canProcess',
            'processingDelegation',
            'delegateUsers',
            'retirementRequired',
            'councilBankAccounts'
        ));
    }

     /**
     * Print memo
     */
    public function preview(Memo $memo)
    {
        $user = auth()->user();

        abort_unless(
            $memo->requesting_officer_id === $user->id
                || $user->isSystemAdmin(),
            403
        );

        $memo->load([
            'department',
            'requestingOfficer',
            'approvalActions.actionUser',
            'budgetAllocations.budgetAllocation',
            'selectedCouncilBankAccount.bank',
            'fuelRequisition.items',
        ]);

        return view('memos.print', [
            'memo' => $memo,
            'pdfMode' => false,
            'previewMode' => true,
        ]);
    }

     public function print(Memo $memo)
    {
         abort_unless($this->canViewMemo(auth()->user(), $memo), 403);

         abort_unless($this->hasCouncilSecretaryApproval($memo), 403);

         $memo->load([
             'department',
             'requestingOfficer',
             'approvalActions.actionUser',
             'budgetAllocations.budgetAllocation',
             'selectedCouncilBankAccount.bank',
             'fuelRequisition.items',
         ]);

         return view('memos.print', [
             'memo' => $memo,
             'pdfMode' => false,
         ]);
    }

    public function approvedDocument(
        Memo $memo,
        PublicNoticeSigningService $publicNoticeSigning
    )
    {
        abort_unless($this->canViewMemo(auth()->user(), $memo), 403);
        abort_unless($this->hasCouncilSecretaryApproval($memo), 403);

        if ($memo->memo_type === 'Public Notice') {
            $attachment = $this->signedPublicNotice(
                $memo,
                $publicNoticeSigning
            );
            abort_unless($attachment, 404, 'Signed Public Notice not found.');

            return response()->file(
                Storage::disk('public')->path($attachment->file_path),
                ['Content-Type' => 'application/pdf']
            );
        }

        $memo->load([
            'department',
            'requestingOfficer',
            'approvalActions.actionUser',
            'budgetAllocations.budgetAllocation',
            'selectedCouncilBankAccount.bank',
            'fuelRequisition.items',
        ]);

        return Pdf::loadView('memos.print', [
            'memo' => $memo,
            'pdfMode' => true,
        ])->setPaper('a4', 'portrait')->stream(
            $memo->memo_number . '_APPROVED.pdf'
        );
    }

    public function download(
        Memo $memo,
        PublicNoticeSigningService $publicNoticeSigning
    )
    {
          abort_unless($this->canViewMemo(auth()->user(), $memo), 403);

          abort_unless($this->hasCouncilSecretaryApproval($memo), 403);

        if ($memo->memo_type === 'Public Notice') {
            $attachment = $this->signedPublicNotice(
                $memo,
                $publicNoticeSigning
            );
            abort_unless($attachment, 404, 'Signed Public Notice not found.');

            return Storage::disk('public')->download(
                $attachment->file_path,
                $attachment->file_name
            );
        }

        $memo->load([
             'department',
             'requestingOfficer',
              'approvalActions.actionUser',
              'budgetAllocations.budgetAllocation',
             'selectedCouncilBankAccount.bank',
             'fuelRequisition.items',
         ]);

          $pdf = Pdf::loadView('memos.print', [
              'memo' => $memo,
              'pdfMode' => true,
          ])->setPaper('a4', 'portrait');

         return $pdf->download(
             $memo->memo_number . '_APPROVED.pdf'
    );
}

    private function canViewMemo($user, Memo $memo): bool
    {
        return $user->canViewAllTransactions()
            || $memo->requesting_officer_id === $user->id
            || (
                $user->canViewDepartmentTransactions()
                && $memo->department_id === $user->department_id
            )
            || $memo->approvalActions()
                ->where('status', 'Pending')
                ->where('assigned_to', $user->id)
                ->exists()
            || \App\Models\TaskDelegation::where('delegated_to', $user->id)
                ->whereIn('status', ['Active', 'Submitted'])
                ->whereHas('approvalAction', fn ($query) =>
                    $query->where('module_type', 'memo')
                        ->where('module_id', $memo->id)
                        ->where('status', 'Pending'))
                ->exists();
    }

    private function hasCouncilSecretaryApproval(Memo $memo): bool
    {
        return $memo->approvalActions()
            ->where('role_required', 'Council Secretary')
            ->where('decision', 'Approved')
            ->whereNotNull('stamp_applied_at')
            ->exists();
    }

    private function signedPublicNotice(
        Memo $memo,
        PublicNoticeSigningService $publicNoticeSigning
    ) {
        $signed = $publicNoticeSigning->signedAttachment($memo);

        if ($signed) {
            return $signed;
        }

        $approval = $memo->approvalActions()
            ->with('actionUser')
            ->where('role_required', 'Council Secretary')
            ->where('decision', 'Approved')
            ->whereNotNull('stamp_applied_at')
            ->latest('step_order')
            ->first();

        return $approval
            ? $publicNoticeSigning->sign($memo, $approval)
            : null;
    }

    private function inputMethodFor(array $module, string $memoType): string
    {
        foreach ($module['input_methods'] ?? [] as $method => $types) {
            foreach ($types as $type) {
                if (str_contains(
                    mb_strtolower($memoType),
                    rtrim(mb_strtolower($type), 's')
                )) {
                    return $method;
                }
            }
        }

        return 'manual_entry';
    }

    private function nextNumber(string $prefix): string
    {
        return sprintf(
            '%s-%s-%06d',
            $prefix,
            now()->format('Y'),
            random_int(1, 999999)
        );
    }

}
