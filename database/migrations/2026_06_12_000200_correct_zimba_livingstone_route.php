<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const ZIMBA = [
        'latitude' => -17.3171444,
        'longitude' => 26.1959771,
    ];

    private const LIVINGSTONE = [
        'latitude' => -17.8531350,
        'longitude' => 25.8614290,
    ];

    public function up(): void
    {
        $zimbaId = DB::table('districts')
            ->where('name', 'Zimba')
            ->where('province', 'Southern')
            ->value('id');
        $livingstoneId = DB::table('districts')
            ->where('name', 'Livingstone')
            ->where('province', 'Southern')
            ->value('id');

        if (! $zimbaId || ! $livingstoneId) {
            return;
        }

        DB::table('districts')->where('id', $zimbaId)->update([
            ...self::ZIMBA,
            'coordinates_verified_at' => now(),
        ]);
        DB::table('districts')->where('id', $livingstoneId)->update([
            ...self::LIVINGSTONE,
            'coordinates_verified_at' => now(),
        ]);

        [$fromId, $toId] = $zimbaId < $livingstoneId
            ? [$zimbaId, $livingstoneId]
            : [$livingstoneId, $zimbaId];

        DB::table('district_routes')->updateOrInsert(
            [
                'from_district_id' => $fromId,
                'to_district_id' => $toId,
            ],
            [
                'distance_km' => 77.70,
                'provider' => 'osrm-town-centres',
                'verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        $ids = DB::table('districts')
            ->whereIn('name', ['Zimba', 'Livingstone'])
            ->where('province', 'Southern')
            ->pluck('id');

        DB::table('district_routes')
            ->whereIn('from_district_id', $ids)
            ->whereIn('to_district_id', $ids)
            ->delete();

        DB::table('districts')
            ->whereIn('id', $ids)
            ->update([
                'latitude' => null,
                'longitude' => null,
                'coordinates_verified_at' => null,
            ]);
    }
};
