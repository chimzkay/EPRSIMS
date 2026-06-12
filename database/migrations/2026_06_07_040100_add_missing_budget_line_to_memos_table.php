<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('memos', 'budget_line')) {
            Schema::table('memos', function (Blueprint $table) {
                $table->string('budget_line')->nullable()->after('description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('memos', 'budget_line')) {
            Schema::table('memos', function (Blueprint $table) {
                $table->dropColumn('budget_line');
            });
        }
    }
};
