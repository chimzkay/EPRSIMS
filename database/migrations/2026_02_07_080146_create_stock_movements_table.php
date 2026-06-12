<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items');

            $table->date('movement_date');

            $table->string('movement_type');
            // GRN | ISSUE | ADJUSTMENT | RETURN | FUEL

            $table->string('reference_type');
            // GRN | ISSUE | FUEL

            $table->unsignedBigInteger('reference_id');

            $table->decimal('qty_in', 14, 2)->default(0);
            $table->decimal('qty_out', 14, 2)->default(0);

            $table->decimal('unit_cost', 14, 2)->nullable();

            $table->text('remarks')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
