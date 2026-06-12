<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('navigation_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('navigation_panels', function (Blueprint $table) {
            $table->foreignId('navigation_group_id')
                ->nullable()
                ->after('id')
                ->constrained('navigation_groups')
                ->nullOnDelete();
            $table->string('route_name')
                ->nullable()
                ->after('slug');
        });

        Schema::create('navigation_group_role', function (Blueprint $table) {
            $table->foreignId('navigation_group_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('role_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->primary(['navigation_group_id', 'role_id']);
        });

        Schema::create('department_navigation_group', function (Blueprint $table) {
            $table->foreignId('navigation_group_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('department_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->primary(['navigation_group_id', 'department_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('department_navigation_group');
        Schema::dropIfExists('navigation_group_role');

        Schema::table('navigation_panels', function (Blueprint $table) {
            $table->dropConstrainedForeignId('navigation_group_id');
            $table->dropColumn('route_name');
        });

        Schema::dropIfExists('navigation_groups');
    }
};
