<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_requisitions', function (Blueprint $table) {
            $table->id();

            $table->string('fuel_req_number')->unique();

            $table->foreignId('department_id')->nullable();

            $table->string('driver_name');
            $table->string('vehicle_registration');

            $table->text('purpose');

            $table->date('request_date');

            $table->string('status')->default('draft');
            // draft | approved | issued | rejected

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_requisitions');
    }
};
