<?php

namespace Tests\Unit;

use App\Models\PurchaseOrder;
use App\Models\PurchaseRequisition;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\TestCase;

class DashboardTransactionStatusTest extends TestCase
{
    public function test_requisition_is_paid_when_its_status_is_paid(): void
    {
        $requisition = new PurchaseRequisition(['status' => 'Paid']);
        $requisition->setRelation('purchaseOrders', new Collection());

        $this->assertTrue($requisition->isPaid());
    }

    public function test_requisition_is_paid_when_a_purchase_order_is_paid(): void
    {
        $requisition = new PurchaseRequisition(['status' => 'Pending']);
        $requisition->setRelation('purchaseOrders', new Collection([
            new PurchaseOrder(['status' => 'Payment Complete']),
        ]));

        $this->assertTrue($requisition->isPaid());
    }

    public function test_purchase_order_uses_linked_supplier_as_payee(): void
    {
        $order = new PurchaseOrder(['supplier_name' => 'Legacy Supplier']);
        $order->setRelation('supplier', new Supplier([
            'supplier_name' => 'Registered Supplier',
        ]));

        $this->assertSame('Registered Supplier', $order->payeeName());
    }
}
