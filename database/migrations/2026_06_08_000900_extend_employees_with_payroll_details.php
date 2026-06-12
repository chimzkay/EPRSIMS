<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('employee_number')->nullable()->unique()->after('id');
            $table->date('date_of_birth')->nullable()->after('last_name');
            $table->date('date_of_engagement')->nullable()->after('date_of_birth');
            $table->string('nrc_number')->nullable()->after('date_of_engagement');
            $table->string('social_security_number')->nullable()->after('nrc_number');
            $table->decimal('leave_balance', 10, 2)->nullable()
                ->after('social_security_number');
            $table->string('gender', 20)->nullable()->after('leave_balance');
            $table->decimal('basic_rate', 18, 2)->nullable()->after('gender');
            $table->string('payroll_type')->nullable()->after('basic_rate');
            $table->string('payment_method')->nullable()->after('payroll_type');
            $table->string('grade')->nullable()->after('payment_method');
            $table->string('source_department_code')->nullable()->after('grade');
            $table->string('source_division_code')->nullable()
                ->after('source_department_code');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->dropUnique(['employee_number']);
            $table->dropColumn([
                'employee_number',
                'date_of_birth',
                'date_of_engagement',
                'nrc_number',
                'social_security_number',
                'leave_balance',
                'gender',
                'basic_rate',
                'payroll_type',
                'payment_method',
                'grade',
                'source_department_code',
                'source_division_code',
            ]);
        });
    }
};
