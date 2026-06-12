<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $table) {

            $table->id();

            $table->foreignId('financial_year_id')
                ->constrained('financial_years')
                ->onDelete('cascade');

            // Hierarchical Structure
            $table->string('head_code')->nullable();
            $table->string('head_name')->nullable();

            $table->string('department_code')->nullable();
            $table->string('department_name')->nullable();

            $table->string('programme_code')->nullable();
            $table->string('programme_name')->nullable();

            $table->string('sub_programme_code')->nullable();
            $table->string('sub_programme_name')->nullable();

            $table->string('commitment_item_code')->nullable();
            $table->string('commitment_item_name')->nullable();

            // Final Vote / Account
            $table->string('account_code');
            $table->string('account_name');

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['financial_year_id', 'account_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chart_of_accounts');
    }
};
