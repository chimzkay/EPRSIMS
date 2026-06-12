<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->string('purpose', 300)
                ->nullable()
                ->after('department');
        });

        DB::table('claim_schedule_items')
            ->join(
                'claim_schedules',
                'claim_schedules.id',
                '=',
                'claim_schedule_items.claim_schedule_id'
            )
            ->update([
                'claim_schedule_items.purpose' => DB::raw(
                    'LEFT(claim_schedules.purpose, 300)'
                ),
            ]);
    }

    public function down(): void
    {
        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->dropColumn('purpose');
        });
    }
};
