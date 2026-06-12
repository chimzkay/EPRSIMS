<?php

namespace Tests\Unit;

use App\Models\AllowancePayment;
use PHPUnit\Framework\TestCase;

class AllowanceFuelCalculationTest extends TestCase
{
    public function test_out_of_district_grz_vehicle_formula(): void
    {
        $this->assertSame(
            330.0,
            AllowancePayment::outOfDistrictFuelAmount(100, 3)
        );
    }

    public function test_local_movement_uses_driver_litres_and_pump_price(): void
    {
        $this->assertSame(
            750.0,
            AllowancePayment::localFuelAmount(25, 30)
        );
    }
}
