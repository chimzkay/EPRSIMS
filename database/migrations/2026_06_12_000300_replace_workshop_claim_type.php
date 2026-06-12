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
            ->where('primary_allowance_type', 'workshop')
            ->update(['primary_allowance_type' => 'councillors_allowance']);
    }

    public function down(): void
    {
        if (! Schema::hasTable('claim_schedule_items')) {
            return;
        }

        DB::table('claim_schedule_items')
            ->where('primary_allowance_type', 'councillors_allowance')
            ->update(['primary_allowance_type' => 'workshop']);
    }
};
