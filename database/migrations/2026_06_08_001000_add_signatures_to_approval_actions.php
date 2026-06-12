<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('approval_actions', function (Blueprint $table) {
            $table->string('signature_type')->nullable()
                ->after('comment');
            $table->longText('signature_data')->nullable()
                ->after('signature_type');
        });
    }

    public function down(): void
    {
        Schema::table('approval_actions', function (Blueprint $table) {
            $table->dropColumn(['signature_type', 'signature_data']);
        });
    }
};
