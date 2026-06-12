<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('districts', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('province');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->timestamp('coordinates_verified_at')->nullable()
                ->after('longitude');
        });

        Schema::create('district_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_district_id')
                ->constrained('districts')
                ->cascadeOnDelete();
            $table->foreignId('to_district_id')
                ->constrained('districts')
                ->cascadeOnDelete();
            $table->decimal('distance_km', 12, 2);
            $table->string('provider');
            $table->timestamp('verified_at');
            $table->timestamps();
            $table->unique(['from_district_id', 'to_district_id']);
        });

        Schema::table('claim_item_fuels', function (Blueprint $table) {
            $table->string('distance_source')->default('route_lookup')
                ->after('distance_km');
        });
    }

    public function down(): void
    {
        Schema::table('claim_item_fuels', function (Blueprint $table) {
            $table->dropColumn('distance_source');
        });

        Schema::dropIfExists('district_routes');

        Schema::table('districts', function (Blueprint $table) {
            $table->dropColumn([
                'latitude',
                'longitude',
                'coordinates_verified_at',
            ]);
        });
    }
};
