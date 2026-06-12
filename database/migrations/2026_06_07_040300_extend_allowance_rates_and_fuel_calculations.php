<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('divisions', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
            $table->string('code')->nullable()->unique()->after('name');
            $table->boolean('is_active')->default(true)->after('code');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('division_id')
                ->nullable()
                ->after('department_id')
                ->constrained('divisions')
                ->nullOnDelete();
        });

        Schema::table('allowance_rates', function (Blueprint $table) {
            $table->foreignId('division_id')
                ->nullable()
                ->after('category_id')
                ->constrained('divisions')
                ->nullOnDelete();
        });

        Schema::table('allowance_payments', function (Blueprint $table) {
            $table->string('council_type')->nullable()->after('allowance_type');
            $table->foreignId('division_id')
                ->nullable()
                ->after('council_type')
                ->constrained('divisions')
                ->nullOnDelete();
            $table->string('fuel_movement_type')->nullable()->after('division_id');
            $table->boolean('uses_grz_vehicle')->default(false)->after('fuel_movement_type');
            $table->decimal('distance_km', 12, 2)->nullable()->after('uses_grz_vehicle');
            $table->decimal('pump_price', 12, 2)->nullable()->after('distance_km');
            $table->decimal('fuel_litres', 12, 2)->nullable()->after('pump_price');
            $table->boolean('retirement_required')->default(false)->after('fuel_litres');
            $table->timestamp('retired_at')->nullable()->after('retirement_required');
        });
    }

    public function down(): void
    {
        Schema::table('allowance_payments', function (Blueprint $table) {
            $table->dropForeign(['division_id']);
            $table->dropColumn([
                'council_type',
                'division_id',
                'fuel_movement_type',
                'uses_grz_vehicle',
                'distance_km',
                'pump_price',
                'fuel_litres',
                'retirement_required',
                'retired_at',
            ]);
        });

        Schema::table('allowance_rates', function (Blueprint $table) {
            $table->dropForeign(['division_id']);
            $table->dropColumn('division_id');
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropForeign(['division_id']);
            $table->dropColumn('division_id');
        });

        Schema::table('divisions', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['name', 'code', 'is_active']);
        });
    }
};
