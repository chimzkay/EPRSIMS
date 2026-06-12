<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('claim_schedule_items')) {
            return;
        }

        DB::table('claim_schedule_items')
            ->orderBy('id')
            ->each(function ($item): void {
                $fuelTotal = Schema::hasTable('claim_item_fuels')
                    ? (float) DB::table('claim_item_fuels')
                        ->where('claim_schedule_item_id', $item->id)
                        ->sum('amount')
                    : 0;

                DB::table('claim_schedule_items')
                    ->where('id', $item->id)
                    ->update([
                        'total_amount' => round(
                            ((float) $item->primary_allowance_amount
                                * (float) $item->days_hours)
                            + (float) $item->transport_amount
                            + $fuelTotal,
                            2
                        ),
                    ]);
            });
    }

    public function down(): void
    {
        // The previous total cannot be reconstructed reliably.
    }
};
