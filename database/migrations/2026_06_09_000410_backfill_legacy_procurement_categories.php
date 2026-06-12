<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categories = config('ewams.modules.procurement.categories', []);

        DB::table('purchase_requisitions')
            ->whereNull('procurement_category')
            ->whereIn('procurement_type', $categories)
            ->update([
                'procurement_category' => DB::raw('procurement_type'),
            ]);
    }

    public function down(): void
    {
        // Legacy category values are valid data and should not be erased.
    }
};
