<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memos', function (Blueprint $table) {
            $table->id();

            $table->string('memo_number')->unique();

            $table->foreignId('department_id')->nullable();
            $table->foreignId('requesting_officer_id')->nullable();

            $table->string('path_type'); // PATH_A | PATH_B
            $table->string('memo_type');

            $table->decimal('estimated_amount', 14, 2)->nullable();

            $table->string('status')->default('draft');

            $table->text('description')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memos');
    }
};
