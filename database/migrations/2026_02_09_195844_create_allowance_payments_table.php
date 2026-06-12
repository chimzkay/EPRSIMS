<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allowance_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('memo_id')
                ->constrained('memos')
                ->cascadeOnDelete();

            $table->foreignId('beneficiary_id')
                ->constrained('beneficiaries')
                ->cascadeOnDelete();

            $table->string('allowance_type');
            // subsistence | lunch | sitting | transport | fuel | other

            $table->decimal('rate', 12, 2)->nullable();
            $table->integer('days')->nullable();

            $table->decimal('total_amount', 14, 2);

            $table->string('status')->default('pending');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allowance_payments');
    }
};
