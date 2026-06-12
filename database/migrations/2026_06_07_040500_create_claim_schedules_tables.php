<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->string('bank_sort_code')->nullable()->after('bank_account_number');
        });

        Schema::create('claim_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('memo_id')->unique()->constrained('memos')->cascadeOnDelete();
            $table->string('schedule_number')->unique();
            $table->date('activity_date')->nullable();
            $table->text('purpose');
            $table->string('status')->default('draft');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::create('claim_schedule_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('claim_schedule_id')
                ->constrained('claim_schedules')
                ->cascadeOnDelete();
            $table->foreignId('beneficiary_id')
                ->nullable()
                ->constrained('beneficiaries')
                ->nullOnDelete();
            $table->string('officer_name');
            $table->string('position')->nullable();
            $table->string('department')->nullable();
            $table->date('claim_date')->nullable();
            $table->time('from_time')->nullable();
            $table->time('to_time')->nullable();
            $table->decimal('days_hours', 10, 2)->default(0);
            $table->decimal('allowance_amount', 14, 2)->default(0);
            $table->decimal('lunch_amount', 14, 2)->default(0);
            $table->decimal('subsistence_amount', 14, 2)->default(0);
            $table->decimal('transport_amount', 14, 2)->default(0);
            $table->decimal('overtime_amount', 14, 2)->default(0);
            $table->decimal('other_amount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->string('bank_name');
            $table->string('bank_account_number');
            $table->string('bank_sort_code');
            $table->string('signature_type')->default('system');
            $table->longText('signature_data')->nullable();
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('claim_schedule_items');
        Schema::dropIfExists('claim_schedules');

        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->dropColumn('bank_sort_code');
        });
    }
};
