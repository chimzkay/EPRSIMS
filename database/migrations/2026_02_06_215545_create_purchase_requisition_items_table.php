<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('purchase_requisition_items', function (Blueprint $table) {
            $table->id();

            // Foreign key to purchase requisitions table
            $table->foreignId('pr_id')
                  ->constrained('purchase_requisitions')
                  ->cascadeOnDelete();

            // Item details
            $table->text('item_description');
            $table->text('specification')->nullable();

            // Quantity and unit
            $table->decimal('quantity', 12, 2);
            $table->string('unit_of_measure')->nullable();

            // Estimated costs
            $table->decimal('estimated_unit_price', 14, 2);
            $table->decimal('estimated_total', 14, 2);

            // Optional remarks
            $table->text('remarks')->nullable();

            // Timestamps
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('purchase_requisition_items');
    }
};