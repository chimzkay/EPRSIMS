<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('approval_actions')) {
            Schema::create('approval_actions', function (Blueprint $table) {
                $table->id();
                $table->string('module_type');
                $table->unsignedBigInteger('module_id');
                $table->integer('step_order')->default(1);
                $table->string('role_required');
                $table->unsignedBigInteger('assigned_to')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('decision')->nullable();
                $table->string('status')->default('Pending');
                $table->text('comment')->nullable();
                $table->string('signature_type')->nullable();
                $table->longText('signature_data')->nullable();
                $table->timestamp('action_time')->nullable();
                $table->timestamp('stamp_applied_at')->nullable();
                $table->timestamps();

                $table->index(['module_type', 'module_id']);
                $table->index(['status', 'role_required']);
                $table->index('assigned_to');
            });
        }

        if (! Schema::hasTable('system_notifications')) {
            Schema::create('system_notifications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('title');
                $table->text('message');
                $table->string('category')->default('System');
                $table->string('module_type')->nullable();
                $table->unsignedBigInteger('module_id')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index('user_id');
                $table->index(['module_type', 'module_id']);
            });
        }
    }

    public function down(): void
    {
        // This migration repairs tables recorded as migrated but physically absent.
    }
};
