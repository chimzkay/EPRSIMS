<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            // Department
            $table->foreignId('department_id')
                ->nullable()
                ->after('role_id')
                ->constrained()
                ->nullOnDelete();

            // Department Unit
            $table->foreignId('department_unit_id')
                ->nullable()
                ->after('department_id')
                ->constrained('department_units')
                ->nullOnDelete();

            // Government Grade
            $table->string('government_grade')
                ->nullable()
                ->after('department_unit_id');

            // ERP Level
            $table->integer('erp_level')
                ->default(1)
                ->after('government_grade');

            // Designation
            $table->string('designation')
                ->nullable()
                ->after('erp_level');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->dropConstrainedForeignId('department_id');

            $table->dropConstrainedForeignId('department_unit_id');

            $table->dropColumn([
                'government_grade',
                'erp_level',
                'designation',
            ]);
        });
    }
};
