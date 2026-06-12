<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('financial_years')) {

            Schema::create('financial_years', function (Blueprint $table) {

                $table->id();

                $table->string('year_name');

                $table->date('start_date');

                $table->date('end_date');

                $table->boolean('is_active')->default(false);

                $table->enum('status', ['open', 'closed'])->default('open');

                $table->timestamps();

            });

        }
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_years');
    }
};
