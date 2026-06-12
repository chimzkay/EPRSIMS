<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('short_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bank_branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')->constrained('banks')->cascadeOnDelete();
            $table->string('name');
            $table->string('sort_code')->nullable();
            $table->boolean('is_other')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->string('source_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['bank_id', 'name']);
        });

        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->foreignId('bank_id')->nullable()->after('phone')
                ->constrained('banks')->nullOnDelete();
            $table->foreignId('bank_branch_id')->nullable()->after('bank_id')
                ->constrained('bank_branches')->nullOnDelete();
            $table->string('bank_branch_name')->nullable()->after('bank_name');
        });

        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->foreignId('bank_id')->nullable()->before('bank_name')
                ->constrained('banks')->nullOnDelete();
            $table->foreignId('bank_branch_id')->nullable()->after('bank_id')
                ->constrained('bank_branches')->nullOnDelete();
            $table->string('bank_branch_name')->nullable()->after('bank_name');
        });
    }

    public function down(): void
    {
        Schema::table('claim_schedule_items', function (Blueprint $table) {
            $table->dropForeign(['bank_id']);
            $table->dropForeign(['bank_branch_id']);
            $table->dropColumn(['bank_id', 'bank_branch_id', 'bank_branch_name']);
        });

        Schema::table('beneficiaries', function (Blueprint $table) {
            $table->dropForeign(['bank_id']);
            $table->dropForeign(['bank_branch_id']);
            $table->dropColumn(['bank_id', 'bank_branch_id', 'bank_branch_name']);
        });

        Schema::dropIfExists('bank_branches');
        Schema::dropIfExists('banks');
    }
};
