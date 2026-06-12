<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grn_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('grn_id')
                ->constrained('grn_notes')
                ->cascadeOnDelete();

            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items');

            $table->string('description');
            $table->string('order_voucher_no')->nullable();
            $table->string('unit')->nullable();

            $table->decimal('quantity', 14, 2);
            $table->decimal('unit_price', 14, 2)->nullable();
            $table->decimal('total_value', 14, 2)->nullable();

            $table->string('serial_number')->nullable();
            $table->string('asset_tag_number')->nullable();
            $table->string('condition')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grn_items');
    }
};
