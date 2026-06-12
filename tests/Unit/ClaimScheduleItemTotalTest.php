<?php

namespace Tests\Unit;

use App\Models\ClaimScheduleItem;
use PHPUnit\Framework\TestCase;

class ClaimScheduleItemTotalTest extends TestCase
{
    public function test_blank_optional_numeric_values_are_normalized_to_zero(): void
    {
        $item = new ClaimScheduleItem([
            'days_hours' => null,
            'transport_amount' => '',
        ]);

        $this->assertSame(0, $item->days_hours);
        $this->assertSame(0, $item->transport_amount);
    }

    public function test_claim_components_are_added_into_one_row_total(): void
    {
        $this->assertSame(
            1575.5,
            ClaimScheduleItem::calculateTotal([
                100,
                75.5,
                100,
                1000,
                250,
                50,
            ])
        );
    }

    public function test_other_allowance_amount_is_included_in_total(): void
    {
        $this->assertSame(
            350.0,
            ClaimScheduleItem::calculateTotal([100, 250])
        );
    }

    public function test_daily_rate_is_multiplied_by_number_of_days(): void
    {
        $item = new ClaimScheduleItem([
            'primary_allowance_amount' => 1100,
            'days_hours' => 4,
        ]);

        $this->assertSame(4400.0, $item->allowance_amount);
    }
}
