<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('store_issue_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('issue_id')
                ->constrained('store_issues')
                ->cascadeOnDelete();

            $table->foreignId('inventory_item_id')
                ->constrained('inventory_items');

            $table->string('serial_number')->nullable();
            $table->string('asset_tag_number')->nullable();

            $table->decimal('quantity_issued', 14, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_issue_items');
    }
};
