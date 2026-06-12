<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asset_register', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items');

            $table->string('asset_tag_number')->unique();
            $table->string('serial_number')->nullable();

            $table->foreignId('assigned_to_employee_id')->nullable();

            $table->date('assigned_date')->nullable();

            $table->string('status')->default('in_store');
            // in_store | issued | disposed | lost

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_register');
    }
};
