<?php

namespace App\Services;

use App\Models\District;
use App\Models\DistrictRoute;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class DistrictRouteService
{
    public function distance(
        District $from,
        District $to,
        bool $refresh = false
    ): array {
        if ($from->is_other || $to->is_other) {
            throw new RuntimeException(
                'Automatic routing is unavailable for Other District.'
            );
        }

        if ($from->is($to)) {
            throw new RuntimeException(
                'Road distance lookup is only available between different districts. Enter the confirmed local movement distance manually.'
            );
        }

        [$first, $second] = $from->id < $to->id
            ? [$from, $to]
            : [$to, $from];

        $cached = DistrictRoute::where('from_district_id', $first->id)
            ->where('to_district_id', $second->id)
            ->first();

        if (
            ! $refresh
            && $cached
            && $cached->verified_at->gte(
                now()->subDays(config('services.routing.cache_days', 365))
            )
        ) {
            return [
                'distance_km' => (float) $cached->distance_km,
                'provider' => $cached->provider,
                'cached' => true,
            ];
        }

        $this->ensureCoordinates($from);
        $this->ensureCoordinates($to);

        $baseUrl = rtrim(config('services.routing.router_url'), '/');
        $coordinates = sprintf(
            '%s,%s;%s,%s',
            $from->longitude,
            $from->latitude,
            $to->longitude,
            $to->latitude
        );

        $response = Http::timeout(15)
            ->acceptJson()
            ->get("{$baseUrl}/route/v1/driving/{$coordinates}", [
                'overview' => 'false',
                'alternatives' => 'false',
                'steps' => 'false',
            ]);

        $metres = $response->successful()
            ? $response->json('routes.0.distance')
            : null;

        if (! is_numeric($metres)) {
            throw new RuntimeException(
                'The road-routing provider could not calculate this route.'
            );
        }

        $distance = round(((float) $metres) / 1000, 2);

        DistrictRoute::updateOrCreate(
            [
                'from_district_id' => $first->id,
                'to_district_id' => $second->id,
            ],
            [
                'distance_km' => $distance,
                'provider' => 'osrm',
                'verified_at' => now(),
            ]
        );

        return [
            'distance_km' => $distance,
            'provider' => 'osrm',
            'cached' => false,
        ];
    }

    private function ensureCoordinates(District $district): void
    {
        if ($district->latitude !== null && $district->longitude !== null) {
            return;
        }

        $response = Cache::lock('routing:nominatim-request', 20)
            ->block(20, function () use ($district) {
                $lastRequest = (float) Cache::get(
                    'routing:nominatim-last-request',
                    0
                );
                $waitMicroseconds = (int) max(
                    0,
                    1_000_000 - ((microtime(true) - $lastRequest) * 1_000_000)
                );

                if ($waitMicroseconds > 0) {
                    usleep($waitMicroseconds);
                }

                $baseUrl = rtrim(
                    config('services.routing.geocoder_url'),
                    '/'
                );
                $response = Http::timeout(15)
                    ->withHeaders([
                        'User-Agent' => config('services.routing.user_agent'),
                    ])
                    ->acceptJson()
                    ->get("{$baseUrl}/search", [
                        'q' => "{$district->name}, {$district->province} Province, Zambia",
                        'format' => 'jsonv2',
                        'limit' => 1,
                        'countrycodes' => 'zm',
                    ]);

                Cache::put(
                    'routing:nominatim-last-request',
                    microtime(true),
                    now()->addMinute()
                );

                return $response;
            });

        $latitude = $response->successful()
            ? $response->json('0.lat')
            : null;
        $longitude = $response->successful()
            ? $response->json('0.lon')
            : null;

        if (! is_numeric($latitude) || ! is_numeric($longitude)) {
            throw new RuntimeException(
                "Coordinates could not be found for {$district->name} District."
            );
        }

        $district->update([
            'latitude' => $latitude,
            'longitude' => $longitude,
            'coordinates_verified_at' => now(),
        ]);
    }
}
