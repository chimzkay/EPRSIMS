<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('districts')
            ->where('name', 'Kabwe')
            ->update([
                'council_name' => 'Kabwe Municipal Council',
                'council_type' => 'Municipal Council',
            ]);
    }

    public function down(): void
    {
        DB::table('districts')
            ->where('name', 'Kabwe')
            ->update([
                'council_name' => 'Kabwe Town Council',
                'council_type' => 'Town Council',
            ]);
    }
};
