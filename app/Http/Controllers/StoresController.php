<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Department;
use App\Models\Employee;
use App\Models\GrnNote;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\StoreIssue;
use App\Rules\AllowedAttachment;
use App\Services\StoreService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class StoresController extends Controller
{
    public function index()
    {
        $this->authorizeStores();

        $orders = PurchaseOrder::query()
            ->with([
                'supplier',
                'purchaseRequisition.memo',
                'purchaseRequisition.items',
                'grnNotes',
                'storeIssues',
                'assets',
                'fuelLedgers',
            ])
            ->whereNotNull('forwarded_to_stores_at')
            ->latest('forwarded_to_stores_at')
            ->paginate(20);

        return view('stores.index', compact('orders'));
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $this->authorizeStores();
        $this->ensureForwarded($purchaseOrder);

        $purchaseOrder->load([
            'supplier',
            'purchaseRequisition.memo',
            'purchaseRequisition.items',
            'grnNotes.items.inventoryItem',
            'storeIssues.items.inventoryItem',
            'assets.inventoryItem',
            'fuelLedgers.vehicle',
        ]);

        $attachments = Attachment::query()
            ->where(function ($query) use ($purchaseOrder) {
                $query->where('module_type', 'purchase_order')
                    ->where('module_id', $purchaseOrder->id);
            })
            ->orWhere(function ($query) use ($purchaseOrder) {
                $query->where('module_type', 'grn')
                    ->whereIn('module_id', $purchaseOrder->grnNotes->pluck('id'));
            })
            ->latest()
            ->get();

        return view('stores.show', [
            'purchaseOrder' => $purchaseOrder,
            'attachments' => $attachments,
            'departments' => Department::where('is_active', true)
                ->orderBy('name')
                ->get(),
            'employees' => Employee::with('department')
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get(),
        ]);
    }

    public function storeGrn(
        Request $request,
        PurchaseOrder $purchaseOrder,
        StoreService $storeService
    ) {
        $this->authorizeStores();
        $this->ensureForwarded($purchaseOrder);
        abort_if(
            $this->isFuel($purchaseOrder),
            422,
            'Fuel requisitions must be processed through the Fuel Ledger.'
        );
        abort_if(
            $purchaseOrder->grnNotes()->exists(),
            422,
            'A Goods Received Note already exists for this Purchase Order.'
        );

        $validated = $request->validate([
            'received_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'delivery_note' => [
                'required',
                'file',
                'max:10240',
                new AllowedAttachment(['pdf', 'jpg', 'jpeg', 'png']),
            ],
            'items' => ['required', 'array', 'min:1'],
            'items.*.pr_item_id' => [
                'required',
                'distinct',
                'exists:purchase_requisition_items,id',
            ],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.condition' => ['required', 'string', 'max:100'],
        ]);

        $deliveryNote = $request->file('delivery_note');
        $deliveryNotePath = $deliveryNote->store(
            'attachments/stores/delivery-notes',
            'public'
        );

        try {
            DB::transaction(function () use (
                $purchaseOrder,
                $validated,
                $storeService,
                $deliveryNote,
                $deliveryNotePath
            ) {
                $requisition = $purchaseOrder->purchaseRequisition()
                    ->with('items')
                    ->firstOrFail();

                $grn = GrnNote::create([
                    'po_id' => $purchaseOrder->id,
                    'grn_number' => $this->nextNumber('GRN'),
                    'received_by' => Auth::id(),
                    'received_date' => $validated['received_date'],
                    'remarks' => $validated['remarks'] ?? null,
                    'status' => 'received',
                ]);

                foreach ($validated['items'] as $row) {
                    $orderedItem = $requisition->items
                        ->firstWhere('id', (int) $row['pr_item_id']);
                    abort_unless($orderedItem, 422, 'Invalid Purchase Order item.');
                    abort_if(
                        (float) $row['quantity'] > (float) $orderedItem->quantity,
                        422,
                        'Received quantity cannot exceed the ordered quantity for '
                            . $orderedItem->item_description . '.'
                    );

                    $inventory = InventoryItem::firstOrCreate(
                        [
                            'item_name' => $orderedItem->item_description,
                            'item_type' => 'consumable',
                        ],
                        [
                            'category' => $requisition->procurement_category,
                            'unit_of_measure' => $orderedItem->unit_of_measure,
                            'current_quantity' => 0,
                            'is_active' => true,
                        ]
                    );

                    $grn->items()->create([
                        'inventory_item_id' => $inventory->id,
                        'description' => $orderedItem->item_description,
                        'order_voucher_no' => $purchaseOrder->po_number,
                        'unit' => $orderedItem->unit_of_measure,
                        'quantity' => $row['quantity'],
                        'unit_price' => $orderedItem->estimated_unit_price,
                        'total_value' =>
                            $row['quantity'] * $orderedItem->estimated_unit_price,
                        'condition' => $row['condition'],
                    ]);
                }

                Attachment::create([
                    'module_type' => 'grn',
                    'module_id' => $grn->id,
                    'file_name' => $deliveryNote->getClientOriginalName(),
                    'file_path' => $deliveryNotePath,
                    'file_type' => $deliveryNote->getClientMimeType(),
                    'document_category' => 'delivery_note',
                    'file_size' => $deliveryNote->getSize(),
                    'uploaded_by' => Auth::id(),
                    'is_mandatory' => true,
                ]);

                $storeService->receiveGoods($grn->id);
                $purchaseOrder->update([
                    'stores_processing_type' => 'consumable',
                    'stores_status' => 'grn_raised',
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($deliveryNotePath);

            throw $exception;
        }

        return back()->with(
            'success',
            'Goods Received Note raised. Generate the Goods Issue Note when the department collects the items.'
        );
    }

    public function storeIssue(
        Request $request,
        PurchaseOrder $purchaseOrder,
        StoreService $storeService
    ) {
        $this->authorizeStores();
        $this->ensureForwarded($purchaseOrder);

        $grn = $purchaseOrder->grnNotes()
            ->with('items.inventoryItem')
            ->latest()
            ->firstOrFail();
        abort_if(
            $purchaseOrder->storeIssues()->exists(),
            422,
            'A Goods Issue Note already exists for this Purchase Order.'
        );

        $validated = $request->validate([
            'department_id' => ['required', 'exists:departments,id'],
            'issued_to_employee_id' => ['nullable', 'exists:employees,id'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'date_issued' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'signature_type' => ['required', Rule::in(['drawn'])],
            'signature_data' => ['required', 'string', 'max:2000000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.grn_item_id' => [
                'required',
                'distinct',
                'exists:grn_items,id',
            ],
            'items.*.quantity_issued' => [
                'required',
                'numeric',
                'min:0.01',
            ],
        ]);
        $this->validateSignature($validated['signature_data']);

        DB::transaction(function () use (
            $purchaseOrder,
            $grn,
            $validated,
            $storeService
        ) {
            $issue = StoreIssue::create([
                'po_id' => $purchaseOrder->id,
                'grn_id' => $grn->id,
                'issue_number' => $this->nextNumber('GIN'),
                'department_id' => $validated['department_id'],
                'issued_to_employee_id' =>
                    $validated['issued_to_employee_id'] ?? null,
                'recipient_name' => $validated['recipient_name'],
                'issued_by_user_id' => Auth::id(),
                'date_issued' => $validated['date_issued'],
                'reference' => $purchaseOrder->po_number,
                'remarks' => $validated['remarks'] ?? null,
                'signature_type' => 'drawn',
                'signature_data' => $validated['signature_data'],
                'signed_at' => now(),
            ]);

            foreach ($validated['items'] as $row) {
                $grnItem = $grn->items
                    ->firstWhere('id', (int) $row['grn_item_id']);
                abort_unless($grnItem, 422, 'Invalid GRN item.');
                abort_if(
                    (float) $row['quantity_issued']
                        > (float) $grnItem->quantity,
                    422,
                    'Issued quantity cannot exceed the received quantity for '
                        . $grnItem->description . '.'
                );

                $issue->items()->create([
                    'inventory_item_id' => $grnItem->inventory_item_id,
                    'quantity_issued' => $row['quantity_issued'],
                ]);
            }

            $storeService->issueGoods($issue->id);
            $grn->update(['status' => 'issued']);
            $purchaseOrder->update([
                'stores_status' => 'completed',
                'stores_completed_at' => now(),
            ]);
        });

        return back()->with(
            'success',
            'Goods Issue Note generated and signed by the recipient.'
        );
    }

    private function authorizeStores(): void
    {
        $user = Auth::user();
        abort_unless(
            $user->isSystemAdmin()
                || $user->hasEffectiveRole('Stores Officer')
                || $user->hasEffectiveRole('Head of Stores'),
            403,
            'Only Stores personnel can process this transaction.'
        );
    }

    private function ensureForwarded(PurchaseOrder $purchaseOrder): void
    {
        abort_unless(
            $purchaseOrder->forwarded_to_stores_at,
            422,
            'This Purchase Order has not been forwarded to Stores.'
        );
    }

    private function isFuel(PurchaseOrder $purchaseOrder): bool
    {
        return $purchaseOrder->purchaseRequisition()
            ->where('procurement_category', 'Fuel Requisition')
            ->exists();
    }

    private function validateSignature(string $signature): void
    {
        abort_unless(
            str_starts_with($signature, 'data:image/png;base64,'),
            422,
            'The recipient must draw a valid signature before submission.'
        );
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
