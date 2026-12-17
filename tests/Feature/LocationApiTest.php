<?php

namespace Tests\Feature;

use App\Models\Owner;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Turf;
use App\Models\User;
use App\Services\LocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LocationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_states_and_cities_endpoints_return_comprehensive_india_locations_by_default(): void
    {
        $statesResponse = $this->getJson(route('locations.states'));

        $statesResponse->assertOk()
            ->assertJsonPath('provider', 'builtin')
            ->assertJsonFragment(['name' => 'Gujarat', 'code' => 'GJ'])
            ->assertJsonFragment(['name' => 'Maharashtra', 'code' => 'MH'])
            ->assertJsonFragment(['name' => 'Karnataka', 'code' => 'KA'])
            ->assertJsonFragment(['name' => 'Delhi', 'code' => 'DL']);

        $gujaratCities = $this->getJson(route('locations.cities', ['state' => 'Gujarat']));
        $gujaratCities->assertOk()
            ->assertJsonFragment(['name' => 'Ahmedabad'])
            ->assertJsonFragment(['name' => 'Surat'])
            ->assertJsonFragment(['name' => 'Vadodara'])
            ->assertJsonFragment(['name' => 'Rajkot'])
            ->assertJsonMissing(['name' => 'Mumbai']);

        $allCities = $this->getJson(route('locations.cities'));
        $allCities->assertOk()
            ->assertJsonFragment(['name' => 'Ahmedabad'])
            ->assertJsonFragment(['name' => 'Mumbai'])
            ->assertJsonFragment(['name' => 'Bengaluru']);
    }

    public function test_location_service_supports_countrystatecity_external_api_and_falls_back_gracefully(): void
    {
        config([
            'services.location.provider' => 'countrystatecity',
            'services.location.api_key' => 'test-csc-key',
            'services.location.api_header' => 'X-CSCAPI-KEY',
            'services.location.country_code' => 'IN',
            'services.location.cache_hours' => 0,
        ]);

        Http::fake([
            'https://api.countrystatecity.in/v1/countries/IN/states' => Http::response([
                ['id' => 1, 'name' => 'Gujarat', 'iso2' => 'GJ'],
                ['id' => 2, 'name' => 'Rajasthan', 'iso2' => 'RJ'],
            ], 200),
            'https://api.countrystatecity.in/v1/countries/IN/states/GJ/cities' => Http::response([
                ['id' => 10, 'name' => 'Ahmedabad'],
                ['id' => 11, 'name' => 'Gandhinagar'],
            ], 200),
        ]);

        $service = app(LocationService::class);
        $states = $service->getStates();
        $cities = $service->getCities('Gujarat');

        $this->assertCount(2, $states);
        $this->assertSame(['Ahmedabad', 'Gandhinagar'], collect($cities)->pluck('name')->all());

        Http::assertSent(fn ($request) => $request->hasHeader('X-CSCAPI-KEY', 'test-csc-key'));
    }

    public function test_location_service_supports_custom_external_api_and_falls_back_on_error(): void
    {
        config([
            'services.location.provider' => 'custom',
            'services.location.api_key' => 'custom-secret',
            'services.location.api_header' => 'Authorization',
            'services.location.states_url' => 'https://geo.example.test/api/states',
            'services.location.cities_url' => 'https://geo.example.test/api/states/{code}/cities',
            'services.location.cache_hours' => 0,
        ]);

        Http::fake([
            'https://geo.example.test/api/states' => Http::response([
                'data' => [
                    ['name' => 'Gujarat', 'code' => 'GJ'],
                ],
            ], 200),
            'https://geo.example.test/api/states/GJ/cities' => Http::response([], 500),
        ]);

        $service = app(LocationService::class);
        $this->assertSame('Gujarat', $service->getStates()[0]['name']);

        // When external cities endpoint fails (500), built-in Gujarat cities remain available cleanly.
        $fallbackCities = $service->cityNames('Gujarat');
        $this->assertContains('Ahmedabad', $fallbackCities);
        $this->assertContains('Surat', $fallbackCities);
    }

    public function test_public_discovery_and_forms_render_cascading_state_and_city_dropdowns(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $adminUser = User::where('email', 'admin@turfsaas.test')->firstOrFail();
        $ownerUser = User::where('email', 'owner@turfsaas.test')->firstOrFail();
        $owner = Owner::create([
            'user_id' => User::factory()->create(['role' => 'owner', 'is_active' => true])->id,
            'business_name' => 'West Zone Turf Club',
            'slug' => 'west-zone-turf-club',
            'email' => 'westzone@example.test',
            'state' => 'Maharashtra',
            'city' => 'Pune',
            'status' => 'active',
        ]);
        $plan = Plan::firstOrFail();
        Subscription::create([
            'owner_id' => $owner->id,
            'plan_id' => $plan->id,
            'billing_cycle' => 'monthly',
            'amount' => $plan->monthly_price,
            'starts_at' => now(),
            'ends_at' => now()->addMonth(),
            'status' => 'active',
        ]);

        Turf::create([
            'owner_id' => $owner->id,
            'name' => 'Pune Elite 7v7 Arena',
            'slug' => 'pune-elite-7v7-arena',
            'address' => 'Baner Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'ground_type' => 'Artificial Grass',
            'capacity' => 14,
            'base_rate_30min' => 700,
            'open_time' => '06:00',
            'close_time' => '23:00',
            'status' => 'approved',
        ]);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk()
            ->assertSee('Bengaluru')
            ->assertSee('Pune')
            ->assertSee('location-picker.js');

        $filteredResponse = $this->get(route('turfs.index', ['state' => 'Maharashtra', 'city' => 'Pune']));
        $filteredResponse->assertOk()
            ->assertSee('Pune Elite 7v7 Arena')
            ->assertSee('All States')
            ->assertSee('Mumbai')
            ->assertSee('Nagpur');

        $registerResponse = $this->get(route('register'));
        $registerResponse->assertOk()
            ->assertSee('data-location-state', false)
            ->assertSee('data-location-city', false)
            ->assertSee('location-picker.js');

        $this->actingAs($ownerUser)->get(route('owner.profile.edit'))
            ->assertOk()
            ->assertSee('data-location-state', false)
            ->assertSee('data-location-city', false);

        $ownerTurf = $ownerUser->owner->turfs()->firstOrFail();

        $this->actingAs($ownerUser)->get(route('owner.turfs.wizard.edit', $ownerTurf))
            ->assertOk()
            ->assertSee('data-location-state', false)
            ->assertSee('data-location-city', false);

        $this->actingAs($adminUser)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('data-location-state', false)
            ->assertSee('data-location-city', false);

        $this->actingAs($adminUser)->get(route('admin.users.edit', $ownerUser))
            ->assertOk()
            ->assertSee('data-location-state', false)
            ->assertSee('data-location-city', false);
    }
}
