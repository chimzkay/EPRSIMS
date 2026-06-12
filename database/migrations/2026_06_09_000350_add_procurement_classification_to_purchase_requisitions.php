<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_requisitions', function (Blueprint $table) {
            $table->string('procurement_category')->nullable()
                ->after('procurement_type');
            $table->string('procurement_method')->nullable()
                ->after('procurement_category');
            $table->boolean('egp_required')->nullable()
                ->after('procurement_method');
            $table->string('egp_status')->nullable()
                ->after('egp_required');
            $table->text('procurement_decision_notes')->nullable()
                ->after('egp_status');
            $table->foreignId('classified_by')->nullable()
                ->after('procurement_decision_notes')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('classified_at')->nullable()
                ->after('classified_by');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_requisitions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('classified_by');
            $table->dropColumn([
                'procurement_category',
                'procurement_method',
                'egp_required',
                'egp_status',
                'procurement_decision_notes',
                'classified_at',
            ]);
        });
    }
};
