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
            $table->boolean('is_driver')->default(false)->after('days_hours');
            $table->decimal('out_of_pocket_amount', 14, 2)
                ->default(0)
                ->after('lunch_amount');
            $table->decimal('fuel_amount', 14, 2)
                ->default(0)
                ->after('subsistence_amount');
        });

        DB::table('claim_schedule_items')->update([
            'fuel_amount' => DB::raw('transport_amount'),
        ]);

        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->dropColumn(['transport_amount', 'overtime_amount']);
        });
    }

    public function down(): void
    {
        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->decimal('transport_amount', 14, 2)
                ->default(0)
                ->after('subsistence_amount');
            $table->decimal('overtime_amount', 14, 2)
                ->default(0)
                ->after('transport_amount');
        });

        DB::table('claim_schedule_items')->update([
            'transport_amount' => DB::raw('fuel_amount'),
        ]);

        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->dropColumn([
                'is_driver',
                'out_of_pocket_amount',
                'fuel_amount',
            ]);
        });
    }
};
