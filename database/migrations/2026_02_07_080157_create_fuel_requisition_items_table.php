<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_requisition_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('fuel_requisition_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('fuel_type');
            $table->decimal('liters', 14, 2);

            $table->decimal('unit_price', 14, 2)->nullable();
            $table->decimal('total_cost', 14, 2)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_requisition_items');
    }
};
