<?php

namespace Tests\Feature;

use App\Models\District;
use App\Services\DistrictRouteService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DistrictRouteServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('province')->nullable();
            $table->boolean('is_other')->default(false);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('coordinates_verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('district_routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_district_id');
            $table->foreignId('to_district_id');
            $table->decimal('distance_km', 10, 2);
            $table->string('provider');
            $table->timestamp('verified_at');
            $table->timestamps();
            $table->unique(['from_district_id', 'to_district_id']);
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('district_routes');
        Schema::dropIfExists('districts');

        parent::tearDown();
    }

    public function test_it_looks_up_and_caches_road_distance(): void
    {
        Http::fake([
            '*search*' => Http::sequence()
                ->push([['lat' => '-17.3222', 'lon' => '26.1914']])
                ->push([['lat' => '-15.3875', 'lon' => '28.3228']]),
            '*route/v1/driving*' => Http::response([
                'routes' => [['distance' => 372450]],
            ]),
        ]);

        $from = District::create([
            'name' => 'Zimba',
            'province' => 'Southern',
        ]);
        $to = District::create([
            'name' => 'Lusaka',
            'province' => 'Lusaka',
        ]);

        $service = app(DistrictRouteService::class);
        $first = $service->distance($from, $to);

        $this->assertSame(372.45, $first['distance_km']);
        $this->assertFalse($first['cached']);
        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/search')) {
                return false;
            }

            return str_contains(
                (string) $request['q'],
                'Zimba, Southern Province, Zambia'
            )
                && ! str_contains((string) $request['q'], 'Zimba District');
        });

        Http::fake(fn () => Http::response([], 500));

        $second = $service->distance($from->fresh(), $to->fresh());

        $this->assertSame(372.45, $second['distance_km']);
        $this->assertTrue($second['cached']);
        Http::assertNothingSent();
    }

    public function test_livingstone_to_zimba_known_route_is_about_78_km(): void
    {
        $zimba = District::create([
            'name' => 'Zimba',
            'province' => 'Southern',
            'latitude' => -17.3171444,
            'longitude' => 26.1959771,
        ]);
        $livingstone = District::create([
            'name' => 'Livingstone',
            'province' => 'Southern',
            'latitude' => -17.8531350,
            'longitude' => 25.8614290,
        ]);

        Http::fake([
            '*route/v1/driving*' => Http::response([
                'routes' => [['distance' => 77703]],
            ]),
        ]);

        $result = app(DistrictRouteService::class)->distance(
            $livingstone,
            $zimba
        );

        $this->assertSame(77.7, $result['distance_km']);
        $this->assertFalse($result['cached']);
    }

    public function test_same_district_requires_confirmed_manual_distance(): void
    {
        $district = District::create([
            'name' => 'Zimba',
            'province' => 'Southern',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('confirmed local movement distance manually');

        app(DistrictRouteService::class)->distance($district, $district);
    }
}
