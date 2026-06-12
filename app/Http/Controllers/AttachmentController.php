<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\GrnNote;
use App\Models\Memo;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\User;
use App\Models\Supplier;
use App\Rules\AllowedAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public function store(Request $request, Memo $memo)
    {
        abort_unless($this->canViewMemo($request->user(), $memo), 403);
        abort_unless(
            $request->user()->hasEffectiveRole('Accounts Officer')
                || $request->user()->isSystemAdmin(),
            403,
            'Supporting documents must be uploaded by the requesting officer when creating the memo.'
        );

        $request->validate([
            'attachment' => [
                'required',
                'file',
                'max:10240',
                new AllowedAttachment(),
            ],
            'document_category' => 'required|in:retirement_receipt,payment_voucher',
        ]);

        $file = $request->file('attachment');
        $category = $request->input('document_category');

        if ($category === 'retirement_receipt') {
            abort_unless(
                $request->user()->hasEffectiveRole('Accounts Officer')
                    || $request->user()->isSystemAdmin(),
                403,
                'Only Accounts can attach retirement receipts.'
            );
        }

        if ($category === 'payment_voucher') {
            abort_unless(
                $request->user()->hasEffectiveRole('Accounts Officer')
                    || $request->user()->isSystemAdmin(),
                403,
                'Only Accounts can attach payment vouchers.'
            );
        }

        $path = $file->store('attachments/memos', 'public');

        Attachment::create([
            'module_type' => 'memo',
            'module_id' => $memo->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $file->getClientMimeType(),
            'document_category' => $category,
            'file_size' => $file->getSize(),
            'uploaded_by' => Auth::id(),
            'is_mandatory' => false,
        ]);

        if ($category === 'retirement_receipt') {
            $memo->allowancePayments()
                ->where('retirement_required', true)
                ->whereNull('retired_at')
                ->update([
                    'retired_at' => now(),
                    'status' => 'retired',
                ]);

            if ($memo->status === 'Awaiting Retirement') {
                $memo->update(['status' => 'Closed']);
            }
        }

        return back()->with(
            'success',
            $category === 'retirement_receipt'
                ? 'Retirement receipt attached and transaction closed.'
                : 'Attachment uploaded successfully.'
        );
    }

    public function view(Attachment $attachment)
    {
        abort_unless(
            $this->canViewAttachment(Auth::user(), $attachment),
            403
        );

        return response()->file(storage_path('app/public/'.$attachment->file_path));
    }

    public function download(Attachment $attachment)
    {
        abort_unless(
            $this->canViewAttachment(Auth::user(), $attachment),
            403
        );

        return Storage::disk('public')->download(
            $attachment->file_path,
            $attachment->file_name
        );
    }

    public function destroy(Attachment $attachment)
    {
        abort_unless(
            Auth::user()->isSystemAdmin()
                || (
                    $attachment->uploaded_by === Auth::id()
                    && in_array(
                        $attachment->document_category,
                        ['retirement_receipt', 'payment_voucher'],
                        true
                    )
                ),
            403
        );

        Storage::disk('public')->delete($attachment->file_path);

        $attachment->delete();

        return back()->with('success', 'Attachment deleted successfully.');
    }

    private function canViewAttachment(
        User $user,
        Attachment $attachment
    ): bool {
        return match ($attachment->module_type) {
            'memo' => $this->canViewMemo(
                $user,
                Memo::find($attachment->module_id)
            ),
            'purchase_requisition' => $this->canViewRequisition(
                $user,
                PurchaseRequisition::find($attachment->module_id)
            ),
            'purchase_order' => $this->canViewRequisition(
                $user,
                PurchaseOrder::find($attachment->module_id)
                    ?->purchaseRequisition,
                PurchaseOrder::find($attachment->module_id)
            ),
            'grn' => $this->canViewRequisition(
                $user,
                GrnNote::find($attachment->module_id)
                    ?->purchaseOrder
                    ?->purchaseRequisition,
                GrnNote::find($attachment->module_id)?->purchaseOrder
            ),
            'supplier' => $user->isSystemAdmin()
                || $user->hasEffectiveRole('Chief Procurement Officer')
                || $user->hasEffectiveRole('Procurement Officer')
                || (
                    Supplier::find($attachment->module_id)
                    && $user->hasEffectiveRole('Director Finance')
                ),
            default => false,
        };
    }

    private function canViewMemo(User $user, ?Memo $memo): bool
    {
        if (! $memo) {
            return false;
        }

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

    private function canViewRequisition(
        User $user,
        ?PurchaseRequisition $requisition,
        ?PurchaseOrder $purchaseOrder = null
    ): bool {
        if (! $requisition) {
            return false;
        }

        return $user->canViewAllTransactions()
            || (
                $purchaseOrder?->forwarded_to_stores_at
                && (
                    $user->hasEffectiveRole('Stores Officer')
                    || $user->hasEffectiveRole('Head of Stores')
                )
            )
            || $requisition->requesting_officer_id === $user->id
            || (
                $user->canViewDepartmentTransactions()
                && $requisition->department_id === $user->department_id
            );
    }
}
