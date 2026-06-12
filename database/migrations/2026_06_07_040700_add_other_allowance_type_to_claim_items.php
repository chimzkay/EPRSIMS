<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->string('other_allowance_type')
                ->nullable()
                ->after('fuel_amount');
        });
    }

    public function down(): void
    {
        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->dropColumn('other_allowance_type');
        });
    }
};
