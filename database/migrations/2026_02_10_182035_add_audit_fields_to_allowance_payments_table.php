<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('allowance_payments', function (Blueprint $table) {

            $table->boolean('audit_cleared')->default(false)->after('finance_confirmed');
            $table->timestamp('audit_cleared_at')->nullable()->after('finance_confirmed_at');

        });
    }

    public function down(): void
    {
        Schema::table('allowance_payments', function (Blueprint $table) {

            $table->dropColumn([
                'audit_cleared',
                'audit_cleared_at',
            ]);

        });
    }
};
