<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pr_quotations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pr_id')
                  ->constrained('purchase_requisitions')
                  ->cascadeOnDelete();

            $table->string('supplier_name');
            $table->decimal('quoted_amount', 14, 2)->nullable();

            $table->string('document_path')->nullable();

            $table->boolean('is_selected')->default(false);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pr_quotations');
    }
};