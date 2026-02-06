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

            $table->unsignedBigInteger('uploaded_by')->nullable();

            $table->boolean('is_mandatory')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};