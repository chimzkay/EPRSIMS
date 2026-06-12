<?php

namespace Tests\Unit;

use App\Models\BudgetAllocation;
use PHPUnit\Framework\TestCase;

class BudgetAllocationTest extends TestCase
{
    public function test_available_amount_deducts_commitments_and_spending(): void
    {
        $allocation = new BudgetAllocation([
            'allocated_amount' => 100000,
            'committed_amount' => 25000,
            'spent_amount' => 15000,
        ]);

        $this->assertSame(60000.0, $allocation->available_amount);
    }
}
