<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budget_allocations', function (Blueprint $table) {
            $table->id();
            $table->string('department_name');
            $table->string('programme_name')->nullable();
            $table->string('sub_programme_name')->nullable();
            $table->text('item_description');
            $table->decimal('allocated_amount', 18, 2);
            $table->decimal('committed_amount', 18, 2)->default(0);
            $table->decimal('spent_amount', 18, 2)->default(0);
            $table->unsignedSmallInteger('financial_year');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['financial_year', 'department_name']);
        });

        Schema::create('memo_budget_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('memo_id')->constrained('memos')->cascadeOnDelete();
            $table->foreignId('budget_allocation_id')
                ->constrained('budget_allocations')
                ->restrictOnDelete();
            $table->decimal('requested_amount', 18, 2);
            $table->text('purpose')->nullable();
            $table->timestamps();

            $table->unique(['memo_id', 'budget_allocation_id']);
        });

        Schema::table('memos', function (Blueprint $table) {
            $table->string('subject')->nullable()->after('memo_type');
            $table->foreignId('selected_council_bank_account_id')
                ->nullable()
                ->after('budget_line')
                ->constrained('council_bank_accounts')
                ->nullOnDelete();
            $table->string('funds_status')->nullable()
                ->after('selected_council_bank_account_id');
            $table->text('finance_comment')->nullable()
                ->after('funds_status');
        });

        Schema::table('approval_actions', function (Blueprint $table) {
            $table->timestamp('stamp_applied_at')->nullable()
                ->after('action_time');
        });
    }

    public function down(): void
    {
        Schema::table('approval_actions', function (Blueprint $table) {
            $table->dropColumn('stamp_applied_at');
        });

        Schema::table('memos', function (Blueprint $table) {
            $table->dropForeign(['selected_council_bank_account_id']);
            $table->dropColumn([
                'subject',
                'selected_council_bank_account_id',
                'funds_status',
                'finance_comment',
            ]);
        });

        Schema::dropIfExists('memo_budget_allocations');
        Schema::dropIfExists('budget_allocations');
    }
};
