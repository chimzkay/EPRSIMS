<?php

namespace App\Services;

use App\Models\AssetRegister;
use App\Models\GrnNote;
use App\Models\InventoryItem;
use App\Models\StockMovement;
use App\Models\StoreIssue;
use Exception;
use Illuminate\Support\Facades\DB;

class StoreService
{
    /*
    |--------------------------------------------------------------------------
    | RECEIVE GOODS (POST GRN)
    |--------------------------------------------------------------------------
    */

    public function receiveGoods($grnId)
    {
        return DB::transaction(function () use ($grnId) {

            $grn = GrnNote::with('items')->findOrFail($grnId);

            foreach ($grn->items as $item) {

                $inventory = InventoryItem::findOrFail($item->inventory_item_id);

                // 1️⃣ Update Stock Balance
                $inventory->current_quantity += $item->quantity;
                $inventory->save();

                // 2️⃣ Create Stock Movement (IN)
                StockMovement::create([
                    'inventory_item_id' => $inventory->id,
                    'movement_date' => now(),
                    'movement_type' => 'GRN',
                    'reference_type' => 'GRN',
                    'reference_id' => $grn->id,
                    'qty_in' => $item->quantity,
                    'qty_out' => 0,
                    'unit_cost' => $item->unit_price,
                ]);

                // 3️⃣ If Asset → Create Asset Register Entry
                if ($inventory->item_type === 'asset') {
                    AssetRegister::create([
                        'inventory_item_id' => $inventory->id,
                        'asset_tag_number' => $item->asset_tag_number,
                        'serial_number' => $item->serial_number,
                        'status' => 'in_store',
                    ]);
                }
            }

            return true;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ISSUE GOODS
    |--------------------------------------------------------------------------
    */

    public function issueGoods($issueId)
    {
        return DB::transaction(function () use ($issueId) {

            $issue = StoreIssue::with('items')->findOrFail($issueId);

            foreach ($issue->items as $item) {

                $inventory = InventoryItem::findOrFail($item->inventory_item_id);

                // 1️⃣ Validate Stock
                if ($inventory->current_quantity < $item->quantity_issued) {
                    throw new Exception('Insufficient stock for item: '.$inventory->item_name);
                }

                // 2️⃣ Reduce Stock
                $inventory->current_quantity -= $item->quantity_issued;
                $inventory->save();

                // 3️⃣ Create Stock Movement (OUT)
                StockMovement::create([
                    'inventory_item_id' => $inventory->id,
                    'movement_date' => now(),
                    'movement_type' => 'ISSUE',
                    'reference_type' => 'ISSUE',
                    'reference_id' => $issue->id,
                    'qty_in' => 0,
                    'qty_out' => $item->quantity_issued,
                ]);

                // 4️⃣ If Asset → Assign Custodian
                if ($inventory->item_type === 'asset') {

                    $asset = AssetRegister::where('asset_tag_number', $item->asset_tag_number)
                        ->first();

                    if ($asset) {
                        $asset->update([
                            'assigned_to_employee_id' => $issue->issued_to_employee_id,
                            'assigned_date' => now(),
                            'status' => 'issued',
                        ]);
                    }
                }
            }

            return true;
        });
    }

    /*
    |--------------------------------------------------------------------------
    | RECALCULATE STOCK (Audit Tool)
    |--------------------------------------------------------------------------
    */

    public function recalculateStock($inventoryItemId)
    {
        $balance = StockMovement::where('inventory_item_id', $inventoryItemId)
            ->selectRaw('SUM(qty_in - qty_out) as total')
            ->value('total');

        $inventory = InventoryItem::findOrFail($inventoryItemId);

        $inventory->current_quantity = $balance ?? 0;
        $inventory->save();

        return $inventory->current_quantity;
    }
}
