<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approval_actions', function (Blueprint $table) {

            $table->integer('step_order')->default(1);

            $table->unsignedBigInteger('assigned_to')
                ->nullable()
                ->after('role_required');

            $table->string('status')
                ->default('Pending')
                ->after('decision');
        });
    }

    public function down(): void
    {
        Schema::table('approval_actions', function (Blueprint $table) {

            $table->dropColumn([
                'step_order',
                'assigned_to',
                'status',
            ]);
        });
    }
};
