<?php

namespace App\Http\Controllers;

use App\Models\AssetRegister;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AssetRegisterController extends Controller
{
    public function index()
    {
        $this->authorizeStores();

        return view('stores.assets.index', [
            'assets' => AssetRegister::with([
                'purchaseOrder',
                'inventoryItem',
                'custodian',
            ])->latest()->paginate(25),
            'purchaseOrders' => PurchaseOrder::with(
                'purchaseRequisition.items'
            )
                ->whereNotNull('forwarded_to_stores_at')
                ->whereIn('stores_status', [
                    'pending',
                    'asset_processing',
                ])
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeStores();

        $validated = $request->validate([
            'po_id' => ['required', 'exists:purchase_orders,id'],
            'asset_name' => ['required', 'string', 'max:255'],
            'asset_category' => ['required', 'string', 'max:150'],
            'asset_tag_number' => [
                'required',
                'string',
                'max:100',
                'unique:asset_register,asset_tag_number',
            ],
            'serial_number' => ['nullable', 'string', 'max:150'],
            'acquired_date' => ['required', 'date'],
        ]);

        DB::transaction(function () use ($validated) {
            $purchaseOrder = PurchaseOrder::findOrFail(
                $validated['po_id']
            );
            abort_unless(
                $purchaseOrder->forwarded_to_stores_at,
                422,
                'The Purchase Order has not been forwarded to Stores.'
            );

            $inventory = InventoryItem::firstOrCreate(
                [
                    'item_name' => $validated['asset_name'],
                    'item_type' => 'asset',
                ],
                [
                    'category' => $validated['asset_category'],
                    'unit_of_measure' => 'Each',
                    'current_quantity' => 0,
                    'is_active' => true,
                ]
            );

            AssetRegister::create($validated + [
                'inventory_item_id' => $inventory->id,
                'status' => 'in_store',
                'created_by' => Auth::id(),
            ]);

            $purchaseOrder->update([
                'stores_processing_type' => 'asset',
                'stores_status' => 'asset_processing',
            ]);
        });

        return back()->with('success', 'Asset added to the Asset Register.');
    }

    public function dispose(Request $request, AssetRegister $asset)
    {
        $this->authorizeStores();
        abort_if($asset->status === 'disposed', 422, 'Asset is already disposed.');

        $validated = $request->validate([
            'remarks' => ['required', 'string', 'max:2000'],
        ]);

        $asset->update([
            'status' => 'disposed',
            'disposal_remarks' => $validated['remarks'],
            'disposed_at' => now(),
            'disposed_by' => Auth::id(),
        ]);

        return back()->with('success', 'Asset marked as disposed.');
    }

    public function complete(PurchaseOrder $purchaseOrder)
    {
        $this->authorizeStores();
        abort_unless(
            $purchaseOrder->forwarded_to_stores_at,
            422,
            'The Purchase Order has not been forwarded to Stores.'
        );

        $expectedAssets = (int) ceil(
            $purchaseOrder->purchaseRequisition()
                ->withSum('items', 'quantity')
                ->firstOrFail()
                ->items_sum_quantity
        );
        $registeredAssets = $purchaseOrder->assets()->count();

        abort_if(
            $registeredAssets < $expectedAssets,
            422,
            "Register all assets before completion. {$registeredAssets} of {$expectedAssets} recorded."
        );

        $purchaseOrder->update([
            'stores_processing_type' => 'asset',
            'stores_status' => 'completed',
            'stores_completed_at' => now(),
        ]);

        return back()->with('success', 'Asset intake completed for this Purchase Order.');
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
}
