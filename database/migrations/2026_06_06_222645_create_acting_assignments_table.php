<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('acting_assignments', function (Blueprint $table) {
    $table->id();

    $table->string('role_name');

    $table->foreignId('substantive_user_id')
        ->nullable()
        ->constrained('users')
        ->nullOnDelete();

    $table->foreignId('acting_user_id')
        ->constrained('users')
        ->cascadeOnDelete();

    $table->date('start_date');
    $table->date('end_date');

    $table->text('reason')->nullable();

    $table->boolean('is_active')->default(true);

    $table->timestamps();
 });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('acting_assignments');
    }
};
