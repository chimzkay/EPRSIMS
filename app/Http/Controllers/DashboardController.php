<?php

namespace App\Http\Controllers;

use App\Models\ApprovalAction;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Memo;
use App\Models\PurchaseRequisition;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $effectiveRoles = $user->effectiveRoleNames();

        $pendingQuery = ApprovalAction::where('status', 'Pending')
            ->where(function ($query) use ($user, $effectiveRoles) {
                $query->where('assigned_to', $user->id)
                    ->orWhere(function ($sub) use ($effectiveRoles) {
                        $sub->whereNull('assigned_to')
                            ->whereIn('role_required', $effectiveRoles);
                    })
                    ->orWhereHas('taskDelegations', function ($sub) use ($user) {
                        $sub->where('delegated_to', $user->id)
                            ->where('status', 'Active');
                    });
            });

        $pendingApprovals = (clone $pendingQuery)->count();
        $pendingItems = (clone $pendingQuery)
            ->with('memo.department')
            ->where('module_type', 'memo')
            ->latest()
            ->take(10)
            ->get();

        $baseMemos = $this->visibleMemos($user);
        $memos = $this->applyMemoFilters(
            clone $baseMemos,
            $request
        )
            ->with([
                'currentPendingApproval',
                'approvalActions:id,module_id,decision',
                'department:id,name',
                'requestingOfficer:id,name',
                'purchaseRequisitions.purchaseOrders.supplier:id,supplier_name',
            ])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $baseRequisitions = $this->visibleRequisitions($user);
        $paidStatuses = ['Paid', 'Payment Complete', 'Completed'];
        $paidRequisitionQuery = (clone $baseRequisitions)
            ->where(function ($query) use ($paidStatuses) {
                $query->whereIn('status', $paidStatuses)
                    ->orWhereHas('purchaseOrders', function ($orderQuery) use ($paidStatuses) {
                        $orderQuery->whereIn('status', $paidStatuses);
                    });
            });

        $kpis = [
            'pending_approvals' => $pendingApprovals,
            'pending_requests' => (clone $baseMemos)
                ->whereHas('currentPendingApproval')
                ->count(),
            'pending_amount' => (clone $baseMemos)
                ->whereHas('currentPendingApproval')
                ->sum('estimated_amount'),
            'paid_transactions' => (clone $paidRequisitionQuery)->count(),
            'paid_amount' => (clone $paidRequisitionQuery)
                ->sum('total_estimated_amount'),
        ];

        $visibleMemoIds = (clone $baseMemos)->pluck('id');
        $visibleOfficerIds = Memo::whereIn('id', $visibleMemoIds)
            ->pluck('requesting_officer_id');
        $visibleDepartmentIds = Memo::whereIn('id', $visibleMemoIds)
            ->pluck('department_id');

        $filterOptions = [
            'memo_types' => Memo::whereIn('id', $visibleMemoIds)
                ->whereNotNull('memo_type')
                ->distinct()
                ->orderBy('memo_type')
                ->pluck('memo_type'),
            'officers' => User::whereIn('id', $visibleOfficerIds)
                ->orderBy('name')
                ->get(['id', 'name']),
            'departments' => Department::whereIn('id', $visibleDepartmentIds)
                ->orderBy('name')
                ->get(['id', 'name']),
            'statuses' => Memo::whereIn('id', $visibleMemoIds)
                ->whereNotNull('status')
                ->distinct()
                ->orderBy('status')
                ->pluck('status'),
            'payees' => \App\Models\PurchaseOrder::whereHas(
                'purchaseRequisition',
                fn ($query) => $query->whereIn('memo_id', $visibleMemoIds)
            )
                ->with('supplier:id,supplier_name')
                ->get()
                ->map(fn ($order) => $order->payeeName())
                ->filter()
                ->unique()
                ->sort()
                ->values(),
        ];

        $dashboardEmployees = $user->isSystemAdmin()
            ? Employee::with(['department', 'division'])
                ->latest()
                ->take(10)
                ->get()
            : collect();
        $employeeCount = $user->isSystemAdmin()
            ? Employee::count()
            : 0;

        return view('dashboard', compact(
            'user',
            'pendingApprovals',
            'pendingItems',
            'memos',
            'kpis',
            'filterOptions',
            'dashboardEmployees',
            'employeeCount'
        ));
    }

    public function documents(PurchaseRequisition $purchaseRequisition)
    {
        $user = Auth::user();
        abort_unless(
            $this->visibleRequisitions($user)
                ->whereKey($purchaseRequisition->id)
                ->exists(),
            403
        );

        $purchaseRequisition->load([
            'memo.attachments',
            'department',
            'user',
            'attachments',
            'purchaseOrders.supplier',
            'purchaseOrders.attachments',
            'purchaseOrders.grnNotes.items',
            'purchaseOrders.grnNotes.attachments',
        ]);

        abort_unless(
            $purchaseRequisition->isPaid(),
            403,
            'The complete document chain is available after payment is complete.'
        );

        return view(
            'dashboard.transaction-documents',
            compact('purchaseRequisition')
        );
    }

    private function visibleRequisitions(User $user): Builder
    {
        $query = PurchaseRequisition::query();

        if ($user->canViewAllTransactions()) {
            return $query;
        }

        if ($user->canViewDepartmentTransactions()) {
            return $query->where('department_id', $user->department_id);
        }

        return $query->where('requesting_officer_id', $user->id);
    }

    private function visibleMemos(User $user): Builder
    {
        $query = Memo::query();

        if ($user->canViewAllTransactions()) {
            return $query;
        }

        if ($user->canViewDepartmentTransactions()) {
            return $query->where('department_id', $user->department_id);
        }

        return $query->where('requesting_officer_id', $user->id);
    }

    private function applyMemoFilters(
        Builder $query,
        Request $request
    ): Builder
    {
        $period = $request->string('period')->toString();

        if ($period === 'today') {
            $query->whereDate('created_at', today());
        } elseif ($period === 'this_week') {
            $query->whereBetween('created_at', [
                now()->startOfWeek(),
                now()->endOfWeek(),
            ]);
        } elseif ($period === 'this_month') {
            $query->whereBetween('created_at', [
                now()->startOfMonth(),
                now()->endOfMonth(),
            ]);
        } elseif ($period === 'this_year') {
            $query->whereYear('created_at', now()->year);
        }

        return $query
            ->when($request->filled('memo_type'), fn ($filtered) =>
                $filtered->where(
                    'memo_type',
                    $request->string('memo_type')->toString()
                ))
            ->when($request->filled('requesting_officer'), fn ($filtered) =>
                $filtered->where('requesting_officer_id', $request->integer('requesting_officer')))
            ->when($request->filled('department'), fn ($filtered) =>
                $filtered->where('department_id', $request->integer('department')))
            ->when($request->filled('status'), function ($filtered) use ($request) {
                $filtered->where(
                    'status',
                    $request->string('status')->toString()
                );
            })
            ->when($request->filled('payee'), function ($filtered) use ($request) {
                $payee = $request->string('payee')->toString();

                $filtered->whereHas(
                    'purchaseRequisitions.purchaseOrders',
                    function ($orders) use ($payee) {
                        $orders->where('supplier_name', $payee)
                            ->orWhereHas('supplier', fn ($supplier) =>
                                $supplier->where('supplier_name', $payee));
                    }
                );
            });
    }
}
