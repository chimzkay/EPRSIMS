<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('navigation_panel_role')) {
            Schema::create('navigation_panel_role', function (Blueprint $table) {
                $table->unsignedBigInteger('navigation_panel_id');
                $table->unsignedBigInteger('role_id');
                $table->primary(['navigation_panel_id', 'role_id']);
            });
        }

        if (! Schema::hasTable('navigation_panel_user')) {
            Schema::create('navigation_panel_user', function (Blueprint $table) {
                $table->unsignedBigInteger('navigation_panel_id');
                $table->unsignedBigInteger('user_id');
                $table->primary(['navigation_panel_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('navigation_group_role')) {
            Schema::create('navigation_group_role', function (Blueprint $table) {
                $table->unsignedBigInteger('navigation_group_id');
                $table->unsignedBigInteger('role_id');
                $table->primary(['navigation_group_id', 'role_id']);
            });
        }

        if (! Schema::hasTable('department_navigation_group')) {
            Schema::create(
                'department_navigation_group',
                function (Blueprint $table) {
                    $table->unsignedBigInteger('navigation_group_id');
                    $table->unsignedBigInteger('department_id');
                    $table->primary([
                        'navigation_group_id',
                        'department_id',
                    ]);
                }
            );
        }
    }

    public function down(): void
    {
        // Repairs migration-ledger drift; do not remove restored access tables.
    }
};
