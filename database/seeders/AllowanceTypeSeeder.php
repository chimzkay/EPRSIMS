<?php

namespace Database\Seeders;

use App\Models\AllowanceType;
use Illuminate\Database\Seeder;

class AllowanceTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['name' => 'Allowance', 'code' => 'allowance', 'category' => 'allowance'],
            ['name' => 'Salary', 'code' => 'salary', 'category' => 'payroll'],
            ['name' => 'Statutory Obligation', 'code' => 'statutory_obligation', 'category' => 'statutory'],
            ['name' => 'Transport', 'code' => 'transport', 'category' => 'transport'],
            ['name' => 'Out of Pocket', 'code' => 'out_of_pocket', 'category' => 'claim'],
            ['name' => 'Lunch', 'code' => 'lunch', 'category' => 'allowance'],
            ['name' => 'Gratuity', 'code' => 'gratuity', 'category' => 'benefit'],
            ['name' => 'Settling In Allowance', 'code' => 'settling_in', 'category' => 'benefit'],
            ['name' => 'Leave Benefits', 'code' => 'leave_benefits', 'category' => 'benefit'],
            ['name' => 'Sitting Allowance', 'code' => 'sitting', 'category' => 'allowance'],
            ['name' => 'Transport Refund', 'code' => 'transport_refund', 'category' => 'refund'],
            ['name' => 'Imprest', 'code' => 'imprest', 'category' => 'imprest'],
            ['name' => 'Fuel Allowance - Out of District', 'code' => 'fuel_out_of_district', 'category' => 'fuel'],
            ['name' => 'Fuel Allowance - Local Movement', 'code' => 'fuel_local_movement', 'category' => 'fuel'],
            ['name' => 'Other', 'code' => 'other', 'category' => 'other'],
        ];

        AllowanceType::query()->update(['is_active' => false]);

        foreach ($types as $type) {
            AllowanceType::updateOrCreate(
                ['code' => $type['code']],
                $type + ['is_active' => true]
            );
        }
    }
}
