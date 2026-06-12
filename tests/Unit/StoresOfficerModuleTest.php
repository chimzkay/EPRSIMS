<?php

namespace Tests\Unit;

use App\Models\AssetRegister;
use App\Models\FuelLedger;
use App\Models\PurchaseOrder;
use Tests\TestCase;

class StoresOfficerModuleTest extends TestCase
{
    public function test_stores_models_expose_required_workflow_relations(): void
    {
        $order = new PurchaseOrder();

        $this->assertSame(
            'asset_register',
            (new AssetRegister())->getTable()
        );
        $this->assertSame('fuel_ledgers', (new FuelLedger())->getTable());
        $this->assertSame(
            'fuel_ledgers',
            $order->fuelLedgers()->getRelated()->getTable()
        );
        $this->assertSame(
            'store_issues',
            $order->storeIssues()->getRelated()->getTable()
        );
    }

    public function test_stores_views_include_required_actions_and_signatures(): void
    {
        $stores = file_get_contents(
            resource_path('views/stores/show.blade.php')
        );
        $assets = file_get_contents(
            resource_path('views/stores/assets/index.blade.php')
        );
        $fuel = file_get_contents(
            resource_path('views/stores/fuel/index.blade.php')
        );
        $signature = file_get_contents(
            resource_path('views/stores/partials/signature-script.blade.php')
        );

        $this->assertStringContainsString('Raise GRN', $stores);
        $this->assertStringContainsString('delivery_note', $stores);
        $this->assertStringContainsString('Generate Signed GIN', $stores);
        $this->assertStringContainsString('Add Assets', $assets);
        $this->assertStringContainsString('Disposal', $assets);
        $this->assertStringContainsString('Complete Asset Intake', $stores);
        $this->assertStringContainsString('Assigned Activity', $fuel);
        $this->assertStringContainsString('Vehicle Registration', $fuel);
        $this->assertStringContainsString('fuel_receipt', $fuel);
        $this->assertStringContainsString("toDataURL('image/png')", $signature);
        $this->assertStringContainsString('hasInk', $signature);
    }

    public function test_final_finance_forwards_physical_items_to_stores(): void
    {
        $controller = file_get_contents(
            app_path('Http/Controllers/WorkflowActionController.php')
        );

        $this->assertStringContainsString(
            "'stores_status' => 'pending'",
            $controller
        );
        $this->assertStringContainsString(
            'Paid Purchase Order Ready for Stores',
            $controller
        );
        $this->assertStringContainsString(
            "'Fuel Requisition'",
            $controller
        );
    }

    public function test_stores_transactions_require_supporting_documents(): void
    {
        $storesController = file_get_contents(
            app_path('Http/Controllers/StoresController.php')
        );
        $fuelController = file_get_contents(
            app_path('Http/Controllers/FuelLedgerController.php')
        );

        $this->assertStringContainsString(
            "'delivery_note' => [",
            $storesController
        );
        $this->assertStringContainsString(
            "'document_category' => 'delivery_note'",
            $storesController
        );
        $this->assertStringContainsString(
            "'fuel_receipt' => [",
            $fuelController
        );
        $this->assertStringContainsString(
            "'document_category' => 'fuel_receipt'",
            $fuelController
        );
    }
}
