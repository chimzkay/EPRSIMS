<?php

namespace Tests\Unit;

use App\Models\ApprovalAction;
use App\Models\Memo;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\PurchaseRequisitionItem;
use App\Models\Supplier;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class PurchaseOrderPdfTemplateTest extends TestCase
{
    public function test_purchase_order_contains_supplier_bank_and_approvals(): void
    {
        $supplier = new Supplier([
            'supplier_name' => 'Test Supplier Limited',
            'tpin' => '1000000000',
            'pacra_number' => 'PACRA-001',
            'zppa_registration_number' => 'ZPPA-001',
            'physical_address' => 'Plot 1, Zimba',
            'bank_name' => 'Test Bank',
            'bank_branch_name' => 'Zimba',
            'bank_account_name' => 'Test Supplier Limited',
            'bank_account_number' => '1234567890',
            'bank_sort_code' => '010101',
        ]);

        $item = new PurchaseRequisitionItem([
            'item_description' => 'Office stationery',
            'quantity' => 2,
            'estimated_unit_price' => 500,
            'estimated_total' => 1000,
        ]);

        $memo = new Memo(['memo_number' => 'MEM-TEST']);
        $approvals = collect([
            $this->approval(
                'Director Finance',
                'Earlier Finance Officer',
                3
            ),
            $this->approval(
                'Council Secretary',
                'Earlier Secretary',
                4
            ),
            $this->approval('Chief Procurement Officer', 'CPO Test'),
            $this->approval('Director Finance', 'Finance Test', 10),
            $this->approval('Council Secretary', 'Secretary Test', 9),
        ]);
        $memo->setRelation('approvalActions', $approvals);

        $requisition = new PurchaseRequisition([
            'pr_number' => 'PR-TEST',
            'procurement_method' => 'e-GP Procurement',
        ]);
        $requisition->setRelation('memo', $memo);
        $requisition->setRelation('items', collect([$item]));

        $processor = new User(['name' => 'Procurement Officer Test']);
        $order = new PurchaseOrder([
            'po_number' => 'PO-TEST',
            'supplier_name' => 'Test Supplier Limited',
            'po_amount' => 1000,
        ]);
        $order->setRelation('supplier', $supplier);
        $order->setRelation('preparedBy', $processor);
        $order->setRelation('purchaseRequisition', $requisition);

        $html = Blade::render(
            file_get_contents(
                resource_path('views/purchase-orders/print.blade.php')
            ),
            [
                'purchaseOrder' => $order,
                'pdfMode' => true,
                'autoPrint' => false,
            ]
        );

        $this->assertStringContainsString('Test Supplier Limited', $html);
        $this->assertStringContainsString('1234567890', $html);
        $this->assertStringContainsString('CPO Test', $html);
        $this->assertStringContainsString('Finance Test', $html);
        $this->assertStringContainsString('Secretary Test', $html);
        $this->assertStringContainsString('Procurement Officer Test', $html);
        $this->assertStringNotContainsString('Earlier Finance Officer', $html);
        $this->assertStringNotContainsString('Earlier Secretary', $html);

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
        $pdf->render();

        $this->assertSame(1, $pdf->getCanvas()->get_page_count());
        $this->assertStringStartsWith('%PDF-', $pdf->output());
    }

    private function approval(
        string $role,
        string $name,
        int $stepOrder = 5
    ): ApprovalAction
    {
        $user = new User(['name' => $name]);
        $action = new ApprovalAction([
            'role_required' => $role,
            'decision' => 'Approved',
            'signature_type' => 'system',
            'signature_data' => 'Digitally signed by ' . $name,
            'action_time' => '2026-06-09 12:00:00',
            'step_order' => $stepOrder,
        ]);
        $action->setRelation('actionUser', $user);

        return $action;
    }
}
