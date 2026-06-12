<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fuel_requisitions', function (Blueprint $table) {
            $table->foreignId('memo_id')
                ->nullable()
                ->unique()
                ->after('id')
                ->constrained('memos')
                ->cascadeOnDelete();
            $table->string('source_location')
                ->nullable()
                ->after('vehicle_registration');
        });
    }

    public function down(): void
    {
        Schema::table('fuel_requisitions', function (Blueprint $table) {
            $table->dropForeign(['memo_id']);
            $table->dropUnique(['memo_id']);
            $table->dropColumn(['memo_id', 'source_location']);
        });
    }
};
