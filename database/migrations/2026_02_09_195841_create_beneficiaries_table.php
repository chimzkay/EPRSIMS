<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beneficiaries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')
                ->constrained('beneficiary_categories')
                ->cascadeOnDelete();

            $table->foreignId('employee_id')
                ->nullable()
                ->constrained('employees')
                ->nullOnDelete();

            $table->string('first_name');
            $table->string('last_name');

            $table->string('institution_name')->nullable();
            $table->string('designation')->nullable();

            $table->string('nrc_number')->nullable();
            $table->string('phone')->nullable();

            $table->string('bank_name')->nullable();
            $table->string('bank_account_number')->nullable();

            $table->text('other_description')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beneficiaries');
    }
};
