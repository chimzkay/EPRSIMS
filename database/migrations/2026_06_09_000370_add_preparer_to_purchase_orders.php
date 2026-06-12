<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->foreignId('prepared_by')->nullable()
                ->after('pr_id')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('preparation_notes')->nullable()
                ->after('po_amount');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prepared_by');
            $table->dropColumn('preparation_notes');
        });
    }
};
