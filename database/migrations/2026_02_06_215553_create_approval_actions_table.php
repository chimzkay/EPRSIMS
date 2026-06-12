<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();

            $table->string('module_type');
            $table->unsignedBigInteger('module_id');

            $table->string('role_required');

            $table->unsignedBigInteger('user_id')->nullable();

            $table->string('decision')->nullable();

            $table->text('comment')->nullable();

            $table->timestamp('action_time')->useCurrent();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_actions');
    }
};
