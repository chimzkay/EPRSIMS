<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('allowance_rates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('category_id')
                ->constrained('beneficiary_categories')
                ->cascadeOnDelete();

            $table->string('allowance_type');
            // subsistence | lunch | sitting | transport | fuel

            $table->decimal('daily_rate', 12, 2);

            $table->string('council_type')->nullable();
            // City | Municipal | Town | Other

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('allowance_rates');
    }
};
