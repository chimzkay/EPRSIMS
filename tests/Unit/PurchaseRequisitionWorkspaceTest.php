<?php

namespace Tests\Unit;

use App\Models\ApprovalAction;
use App\Models\Department;
use App\Models\Memo;
use App\Models\PurchaseRequisition;
use App\Models\PurchaseRequisitionItem;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class PurchaseRequisitionWorkspaceTest extends TestCase
{
    public function test_memo_creation_does_not_include_requisition_item_fields(): void
    {
        $template = file_get_contents(
            resource_path('views/memos/create.blade.php')
        );

        $this->assertStringNotContainsString(
            'First Purchase Requisition Item',
            $template
        );
        $this->assertStringNotContainsString(
            'name="item_description"',
            $template
        );
        $this->assertStringNotContainsString(
            'name="estimated_unit_price"',
            $template
        );
    }

    public function test_purchase_requisition_renders_as_an_a4_document(): void
    {
        $user = new User(['name' => 'Test Requesting Officer']);
        $user->setRelation('role', null);
        $department = new Department(['name' => 'Administration']);
        $memo = new Memo([
            'memo_number' => 'MEM-TEST-001',
            'subject' => 'Procurement of laptop computers',
            'description' => 'Purchase office equipment.',
        ]);
        $memo->setRelation('budgetAllocations', collect());
        $financeOfficer = new User(['name' => 'Test Director Finance']);
        $financeApproval = new ApprovalAction([
            'role_required' => 'Director Finance',
            'decision' => 'Approved',
            'signature_type' => 'system',
            'signature_data' => 'Digitally signed by Test Director Finance',
            'action_time' => '2026-06-09 12:00:00',
        ]);
        $financeApproval->setRelation('actionUser', $financeOfficer);
        $memo->setRelation(
            'approvalActions',
            collect([$financeApproval])
        );

        $item = new PurchaseRequisitionItem([
            'item_description' => 'Laptop computer',
            'specification' => 'Business laptop with 16 GB RAM.',
            'quantity' => 2,
            'unit_of_measure' => 'Each',
            'estimated_unit_price' => 15000,
            'estimated_total' => 30000,
        ]);

        $requisition = new PurchaseRequisition([
            'pr_number' => 'PR-TEST-001',
            'procurement_type' => 'Goods',
            'procurement_category' => 'Goods',
            'procurement_method' => 'e-GP Procurement',
            'justification' => 'Purchase office equipment.',
            'total_estimated_amount' => 30000,
            'status' => 'draft',
        ]);
        $requisition->setRelation('items', collect([$item]));
        $requisition->setRelation('memo', $memo);
        $requisition->setRelation('department', $department);
        $requisition->setRelation('user', $user);

        $html = Blade::render(
            file_get_contents(
                resource_path(
                    'views/purchase-requisitions/print.blade.php'
                )
            ),
            [
                'purchaseRequisition' => $requisition,
                'pdfMode' => true,
                'autoPrint' => false,
            ]
        );

        $this->assertStringContainsString('Zimba Town Council', $html);
        $this->assertStringContainsString(
            'Procurement Requisition Form',
            $html
        );
        $this->assertStringContainsString(
            'The Public Procurement Act, 2020',
            $html
        );
        $this->assertStringContainsString('Laptop computer', $html);
        $this->assertStringContainsString('Head of Department', $html);
        $this->assertStringContainsString(
            'Town Clerk / Council Secretary',
            $html
        );
        $this->assertStringContainsString(
            'Acting Council Secretary',
            $html
        );
        $this->assertStringContainsString(
            'Confirmation of Funding',
            $html
        );
        $this->assertStringContainsString(
            'Test Director Finance',
            $html
        );
        $this->assertStringContainsString('09/06/2026', $html);
        $this->assertStringContainsString(
            'size: A4 portrait',
            $html
        );

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'portrait');
        $pdf->render();

        $this->assertSame(1, $pdf->getCanvas()->get_page_count());
        $this->assertStringStartsWith('%PDF-', $pdf->output());
    }

    public function test_purchase_order_workspace_can_submit_to_audit(): void
    {
        $template = file_get_contents(
            resource_path('views/purchase-requisitions/show.blade.php')
        );
        $workflowController = file_get_contents(
            app_path('Http/Controllers/WorkflowActionController.php')
        );

        $this->assertStringContainsString(
            "status' => 'submitted_to_audit",
            $workflowController
        );
        $this->assertStringContainsString(
            "status' => 'pre_audited",
            $workflowController
        );
        $this->assertStringContainsString(
            'Procurement classification is incomplete.',
            $template
        );
        $this->assertStringContainsString(
            'before signing and submitting this Purchase Order to Audit',
            $template
        );
        $this->assertStringContainsString(
            'View / Print Purchase Order',
            $template
        );
        $this->assertStringContainsString(
            'Download Purchase Order',
            $template
        );
        $this->assertStringContainsString(
            'Sign and Submit to Council Audit',
            $template
        );

        $memoTemplate = file_get_contents(
            resource_path('views/memos/show.blade.php')
        );
        $this->assertStringContainsString(
            'Open Purchase Requisition',
            $memoTemplate
        );
        $this->assertStringContainsString(
            'Open Purchase Order',
            $memoTemplate
        );
    }

    public function test_cpo_approval_reports_incomplete_procurement_normally(): void
    {
        $workflowController = file_get_contents(
            app_path('Http/Controllers/WorkflowActionController.php')
        );
        $memoTemplate = file_get_contents(
            resource_path('views/memos/show.blade.php')
        );

        $this->assertStringContainsString(
            'ValidationException::withMessages',
            $workflowController
        );
        $this->assertStringContainsString(
            'including its procurement method',
            $workflowController
        );
        $this->assertStringContainsString(
            '$cpoClassificationMissing',
            $memoTemplate
        );
        $this->assertStringContainsString(
            '@disabled($cpoClassificationMissing)',
            $memoTemplate
        );
    }
}
