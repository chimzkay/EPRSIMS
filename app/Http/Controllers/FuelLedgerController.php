<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Employee;
use App\Models\FuelLedger;
use App\Models\PurchaseOrder;
use App\Models\Vehicle;
use App\Rules\AllowedAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class FuelLedgerController extends Controller
{
    public function index()
    {
        $this->authorizeStores();

        return view('stores.fuel.index', [
            'entries' => FuelLedger::with([
                'purchaseOrder',
                'vehicle',
                'drawerEmployee',
                'issuer',
            ])->latest('issue_date')->paginate(25),
            'purchaseOrders' => PurchaseOrder::with(
                'purchaseRequisition'
            )
                ->whereNotNull('forwarded_to_stores_at')
                ->whereHas('purchaseRequisition', fn ($query) =>
                    $query->where(
                        'procurement_category',
                        'Fuel Requisition'
                    )
                )
                ->whereDoesntHave('fuelLedgers')
                ->latest()
                ->get(),
            'vehicles' => Vehicle::where('is_active', true)
                ->orderBy('registration_number')
                ->get(),
            'employees' => Employee::orderBy('first_name')
                ->orderBy('last_name')
                ->get(),
            'fuelReceipts' => Attachment::query()
                ->where('module_type', 'purchase_order')
                ->where('document_category', 'fuel_receipt')
                ->latest()
                ->get()
                ->keyBy('module_id'),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeStores();

        $validated = $request->validate([
            'po_id' => ['required', 'exists:purchase_orders,id'],
            'issue_date' => ['required', 'date'],
            'activity' => ['required', 'string', 'max:500'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'vehicle_registration' => ['required', 'string', 'max:100'],
            'vehicle_details' => ['nullable', 'string', 'max:500'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'unit' => ['required', 'string', 'max:50'],
            'fuel_type' => ['required', 'string', 'max:100'],
            'drawer_employee_id' => ['nullable', 'exists:employees,id'],
            'drawer_name' => ['required', 'string', 'max:255'],
            'signature_type' => ['required', Rule::in(['drawn'])],
            'signature_data' => ['required', 'string', 'max:2000000'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'fuel_receipt' => [
                'required',
                'file',
                'max:10240',
                new AllowedAttachment(['pdf', 'jpg', 'jpeg', 'png']),
            ],
        ]);
        abort_unless(
            str_starts_with(
                $validated['signature_data'],
                'data:image/png;base64,'
            ),
            422,
            'The fuel drawer must draw a valid signature.'
        );

        $purchaseOrder = PurchaseOrder::with(
            'purchaseRequisition'
        )->findOrFail($validated['po_id']);
        abort_unless(
            $purchaseOrder->forwarded_to_stores_at,
            422,
            'The Purchase Order has not been forwarded to Stores.'
        );
        abort_unless(
            $purchaseOrder->purchaseRequisition?->procurement_category
                === 'Fuel Requisition',
            422,
            'Select a Fuel Requisition Purchase Order.'
        );
        abort_if(
            $purchaseOrder->fuelLedgers()->exists(),
            422,
            'This fuel Purchase Order has already been issued.'
        );

        $fuelReceipt = $request->file('fuel_receipt');
        $fuelReceiptPath = $fuelReceipt->store(
            'attachments/stores/fuel-receipts',
            'public'
        );

        unset($validated['fuel_receipt']);

        try {
            DB::transaction(function () use (
                $validated,
                $purchaseOrder,
                $fuelReceipt,
                $fuelReceiptPath
            ) {
                FuelLedger::create($validated + [
                    'ledger_number' => $this->nextNumber(),
                    'signature_type' => 'drawn',
                    'signed_at' => now(),
                    'issued_by' => Auth::id(),
                ]);

                Attachment::create([
                    'module_type' => 'purchase_order',
                    'module_id' => $purchaseOrder->id,
                    'file_name' => $fuelReceipt->getClientOriginalName(),
                    'file_path' => $fuelReceiptPath,
                    'file_type' => $fuelReceipt->getClientMimeType(),
                    'document_category' => 'fuel_receipt',
                    'file_size' => $fuelReceipt->getSize(),
                    'uploaded_by' => Auth::id(),
                    'is_mandatory' => true,
                ]);

                $purchaseOrder->update([
                    'stores_processing_type' => 'fuel',
                    'stores_status' => 'completed',
                    'stores_completed_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($fuelReceiptPath);

            throw $exception;
        }

        return back()->with('success', 'Fuel issue recorded in the Fuel Ledger.');
    }

    private function authorizeStores(): void
    {
        $user = Auth::user();
        abort_unless(
            $user->isSystemAdmin()
                || $user->hasEffectiveRole('Stores Officer')
                || $user->hasEffectiveRole('Head of Stores'),
            403
        );
    }

    private function nextNumber(): string
    {
        return sprintf(
            'FUEL-%s-%06d',
            now()->format('Y'),
            random_int(1, 999999)
        );
    }
}
