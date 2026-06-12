<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('province')->nullable();
            $table->string('council_name')->nullable();
            $table->string('council_type')->nullable();
            $table->boolean('is_other')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['name', 'province']);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('registration_number')->nullable()->unique()->after('id');
            $table->string('description')->nullable()->after('registration_number');
            $table->boolean('is_active')->default(true)->after('description');
        });

        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->string('officer_source')->default('external')->after('beneficiary_id');
            $table->foreignId('employee_id')->nullable()->after('officer_source')
                ->constrained('employees')->nullOnDelete();
            $table->foreignId('from_district_id')->nullable()->after('department')
                ->constrained('districts')->nullOnDelete();
            $table->foreignId('to_district_id')->nullable()->after('from_district_id')
                ->constrained('districts')->nullOnDelete();
            $table->string('other_from_district')->nullable()->after('to_district_id');
            $table->string('other_to_district')->nullable()->after('other_from_district');
            $table->string('primary_allowance_type')->nullable()->after('days_hours');
            $table->decimal('primary_allowance_amount', 14, 2)->default(0)
                ->after('primary_allowance_type');
            $table->decimal('transport_amount', 14, 2)->default(0)
                ->after('primary_allowance_amount');
        });

        DB::table('claim_schedule_items')->update([
            'primary_allowance_type' => DB::raw(
                "CASE
                    WHEN subsistence_amount > 0 THEN 'subsistence'
                    WHEN out_of_pocket_amount > 0 THEN 'out_of_pocket'
                    WHEN lunch_amount > 0 THEN 'lunch'
                    WHEN other_amount > 0 THEN 'other'
                    ELSE 'allowance'
                END"
            ),
            'primary_allowance_amount' => DB::raw(
                'GREATEST(subsistence_amount, out_of_pocket_amount, lunch_amount, other_amount, allowance_amount)'
            ),
        ]);

        Schema::create('claim_item_fuels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_schedule_item_id')
                ->constrained('claim_schedule_items')
                ->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()
                ->constrained('vehicles')->nullOnDelete();
            $table->string('vehicle_registration');
            $table->decimal('distance_km', 12, 2);
            $table->decimal('pump_price', 12, 2);
            $table->decimal('amount', 14, 2);
            $table->timestamps();
        });

        DB::table('claim_item_fuels')->insertUsing(
            [
                'claim_schedule_item_id',
                'vehicle_registration',
                'distance_km',
                'pump_price',
                'amount',
                'created_at',
                'updated_at',
            ],
            DB::table('claim_schedule_items')
                ->selectRaw(
                    "id, 'Legacy GRZ Vehicle', 0, 0, fuel_amount, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP"
                )
                ->where('fuel_amount', '>', 0)
        );

        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->dropColumn([
                'from_time',
                'to_time',
                'is_driver',
                'allowance_amount',
                'lunch_amount',
                'out_of_pocket_amount',
                'subsistence_amount',
                'fuel_amount',
                'other_amount',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->time('from_time')->nullable();
            $table->time('to_time')->nullable();
            $table->boolean('is_driver')->default(false);
            $table->decimal('allowance_amount', 14, 2)->default(0);
            $table->decimal('lunch_amount', 14, 2)->default(0);
            $table->decimal('out_of_pocket_amount', 14, 2)->default(0);
            $table->decimal('subsistence_amount', 14, 2)->default(0);
            $table->decimal('fuel_amount', 14, 2)->default(0);
            $table->decimal('other_amount', 14, 2)->default(0);
        });

        Schema::dropIfExists('claim_item_fuels');

        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->dropForeign(['employee_id']);
            $table->dropForeign(['from_district_id']);
            $table->dropForeign(['to_district_id']);
            $table->dropColumn([
                'officer_source',
                'employee_id',
                'from_district_id',
                'to_district_id',
                'other_from_district',
                'other_to_district',
                'primary_allowance_type',
                'primary_allowance_amount',
                'transport_amount',
            ]);
        });

        Schema::table('vehicles', function (Blueprint $table) {
            $table->dropUnique(['registration_number']);
            $table->dropColumn(['registration_number', 'description', 'is_active']);
        });

        Schema::dropIfExists('districts');
    }
};
