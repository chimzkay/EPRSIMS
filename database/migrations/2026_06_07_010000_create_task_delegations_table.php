<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_delegations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_action_id')
                ->constrained('approval_actions')
                ->cascadeOnDelete();
            $table->foreignId('delegated_by')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('delegated_to')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->text('reason');
            $table->string('status')->default('Active');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_delegations');
    }
};
