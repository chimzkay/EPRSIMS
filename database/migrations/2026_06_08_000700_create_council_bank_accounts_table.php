<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('council_bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bank_id')
                ->constrained('banks')
                ->restrictOnDelete();
            $table->string('account_name');
            $table->string('account_number')->nullable();
            $table->string('currency_code', 3)->default('ZMW');
            $table->decimal('opening_balance', 18, 2)->default(0);
            $table->date('opening_balance_as_of');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(
                ['bank_id', 'account_name'],
                'council_bank_accounts_bank_name_unique'
            );
            $table->index('opening_balance_as_of');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('council_bank_accounts');
    }
};
