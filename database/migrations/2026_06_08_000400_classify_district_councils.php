<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const CITY_COUNCILS = [
        'Lusaka',
        'Kitwe',
        'Chipata',
        'Livingstone',
        'Ndola',
    ];

    private const MUNICIPAL_COUNCILS = [
        'Choma',
        'Mazabuka',
        'Chongwe',
        'Kasama',
        'Mongu',
        'Mansa',
        'Chinsali',
    ];

    public function up(): void
    {
        DB::table('districts')
            ->where('is_other', false)
            ->update(['council_type' => 'Town Council']);

        DB::table('districts')
            ->whereIn('name', self::CITY_COUNCILS)
            ->update(['council_type' => 'City Council']);

        DB::table('districts')
            ->whereIn('name', self::MUNICIPAL_COUNCILS)
            ->update(['council_type' => 'Municipal Council']);

        DB::table('districts')
            ->where('is_other', false)
            ->orderBy('id')
            ->eachById(function ($district) {
                DB::table('districts')
                    ->where('id', $district->id)
                    ->update([
                        'council_name' => "{$district->name} {$district->council_type}",
                    ]);
            });
    }

    public function down(): void
    {
        DB::table('districts')
            ->where('is_other', false)
            ->update(['council_type' => 'Other Council']);

        DB::table('districts')
            ->where('is_other', false)
            ->orderBy('id')
            ->eachById(function ($district) {
                DB::table('districts')
                    ->where('id', $district->id)
                    ->update([
                        'council_name' => "{$district->name} Council",
                    ]);
            });
    }
};
