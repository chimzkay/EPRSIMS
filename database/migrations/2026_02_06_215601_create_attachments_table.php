<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();

            $table->string('module_type');
            $table->unsignedBigInteger('module_id');

            $table->string('file_name');
            $table->string('file_path');

            $table->string('file_type')->nullable();
            $table->bigInteger('file_size')->nullable();

            $table->unsignedBigInteger('uploaded_by')->nullable();

            $table->boolean('is_mandatory')->default(false);

            $table->timestamps();

            // Optional foreign key to users table
            $table->foreign('uploaded_by')
                ->references('id')
                ->on('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
