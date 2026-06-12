<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_issues', function (Blueprint $table) {
            $table->id();

            $table->string('issue_number')->unique();

            $table->foreignId('department_id')->nullable();
            $table->foreignId('issued_to_employee_id')->nullable();
            $table->foreignId('issued_by_user_id');

            $table->date('date_issued');

            $table->string('reference')->nullable();
            $table->text('remarks')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_issues');
    }
};
