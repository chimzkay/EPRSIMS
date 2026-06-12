<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('task_delegations')) {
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
                $table->text('submission_comment')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();
            });

            return;
        }

        if (! Schema::hasColumn('task_delegations', 'submission_comment')) {
            Schema::table('task_delegations', function (Blueprint $table) {
                $table->text('submission_comment')->nullable()
                    ->after('status');
            });
        }

        if (! Schema::hasColumn('task_delegations', 'submitted_at')) {
            Schema::table('task_delegations', function (Blueprint $table) {
                $table->timestamp('submitted_at')->nullable()
                    ->after('submission_comment');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('task_delegations')) {
            return;
        }

        Schema::table('task_delegations', function (Blueprint $table) {
            $table->dropColumn([
                'submission_comment',
                'submitted_at',
            ]);
        });
    }
};
