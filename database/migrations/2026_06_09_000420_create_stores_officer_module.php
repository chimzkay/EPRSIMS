<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('stores_status')->nullable()->after('status');
            $table->string('stores_processing_type')->nullable()
                ->after('stores_status');
            $table->timestamp('forwarded_to_stores_at')->nullable()
                ->after('issued_at');
            $table->timestamp('stores_completed_at')->nullable()
                ->after('forwarded_to_stores_at');
        });

        Schema::table('grn_notes', function (Blueprint $table) {
            $table->string('status')->default('received')->after('remarks');
        });

        Schema::table('store_issues', function (Blueprint $table) {
            $table->foreignId('po_id')->nullable()
                ->after('id')
                ->constrained('purchase_orders')
                ->nullOnDelete();
            $table->foreignId('grn_id')->nullable()
                ->after('po_id')
                ->constrained('grn_notes')
                ->nullOnDelete();
            $table->string('recipient_name')->nullable()
                ->after('issued_to_employee_id');
            $table->string('signature_type')->nullable()
                ->after('remarks');
            $table->longText('signature_data')->nullable()
                ->after('signature_type');
            $table->timestamp('signed_at')->nullable()
                ->after('signature_data');
        });

        Schema::table('asset_register', function (Blueprint $table) {
            $table->foreignId('po_id')->nullable()
                ->after('id')
                ->constrained('purchase_orders')
                ->nullOnDelete();
            $table->string('asset_name')->nullable()
                ->after('inventory_item_id');
            $table->string('asset_category')->nullable()
                ->after('asset_name');
            $table->date('acquired_date')->nullable()
                ->after('assigned_date');
            $table->foreignId('created_by')->nullable()
                ->after('status')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('disposal_remarks')->nullable()
                ->after('created_by');
            $table->timestamp('disposed_at')->nullable()
                ->after('disposal_remarks');
            $table->foreignId('disposed_by')->nullable()
                ->after('disposed_at')
                ->constrained('users')
                ->nullOnDelete();
        });

        Schema::create('fuel_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('po_id')
                ->constrained('purchase_orders')
                ->cascadeOnDelete();
            $table->foreignId('vehicle_id')->nullable()
                ->constrained('vehicles')
                ->nullOnDelete();
            $table->foreignId('drawer_employee_id')->nullable()
                ->constrained('employees')
                ->nullOnDelete();
            $table->string('ledger_number')->unique();
            $table->date('issue_date');
            $table->string('activity');
            $table->string('vehicle_registration');
            $table->string('vehicle_details')->nullable();
            $table->decimal('quantity', 14, 2);
            $table->string('unit')->default('Litres');
            $table->string('fuel_type')->nullable();
            $table->string('drawer_name');
            $table->string('signature_type');
            $table->longText('signature_data');
            $table->timestamp('signed_at');
            $table->foreignId('issued_by')
                ->constrained('users');
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_ledgers');

        Schema::table('asset_register', function (Blueprint $table) {
            $table->dropConstrainedForeignId('po_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('disposed_by');
            $table->dropColumn([
                'asset_name',
                'asset_category',
                'acquired_date',
                'disposal_remarks',
                'disposed_at',
            ]);
        });

        Schema::table('store_issues', function (Blueprint $table) {
            $table->dropConstrainedForeignId('po_id');
            $table->dropConstrainedForeignId('grn_id');
            $table->dropColumn([
                'recipient_name',
                'signature_type',
                'signature_data',
                'signed_at',
            ]);
        });

        Schema::table('grn_notes', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn([
                'stores_status',
                'stores_processing_type',
                'forwarded_to_stores_at',
                'stores_completed_at',
            ]);
        });
    }
};
