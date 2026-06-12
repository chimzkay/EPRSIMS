<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('allowance_payments', function (Blueprint $table) {

            $table->boolean('hod_approved')->default(false)->after('status');
            $table->boolean('finance_confirmed')->default(false)->after('hod_approved');

            $table->timestamp('submitted_at')->nullable()->after('finance_confirmed');
            $table->timestamp('hod_approved_at')->nullable()->after('submitted_at');
            $table->timestamp('finance_confirmed_at')->nullable()->after('hod_approved_at');
            $table->timestamp('paid_at')->nullable()->after('finance_confirmed_at');

        });
    }

    public function down(): void
    {
        Schema::table('allowance_payments', function (Blueprint $table) {

            $table->dropColumn([
                'hod_approved',
                'finance_confirmed',
                'submitted_at',
                'hod_approved_at',
                'finance_confirmed_at',
                'paid_at',
            ]);

        });
    }
};
