<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requisitions', function (Blueprint $table) {
            $table->id();

            $table->string('pr_number')->unique();
            $table->unsignedBigInteger('memo_id');

            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('requesting_officer_id');

            $table->string('procurement_type');

            $table->text('justification');
            $table->string('budget_line')->nullable();

            $table->decimal('total_estimated_amount', 14, 2)->default(0);

            $table->string('status')->default('draft');

            $table->boolean('hod_approved')->default(false);
            $table->boolean('finance_confirmed')->default(false);
            $table->boolean('procurement_reviewed')->default(false);

            $table->timestamp('submitted_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_requisitions');
    }
};
