<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('navigation_panels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('navigation_panel_role', function (Blueprint $table) {
            $table->foreignId('navigation_panel_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('role_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->primary(['navigation_panel_id', 'role_id']);
        });

        Schema::create('navigation_panel_user', function (Blueprint $table) {
            $table->foreignId('navigation_panel_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->primary(['navigation_panel_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('navigation_panel_user');
        Schema::dropIfExists('navigation_panel_role');
        Schema::dropIfExists('navigation_panels');
    }
};
