<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DeliveryGeocodingTest extends TestCase
{
    use RefreshDatabase;

    public function test_address_is_located_inside_osorno_and_cached(): void
    {
        Cache::flush();
        Http::fake([
            'nominatim.openstreetmap.org/*' => Http::response([[
                'lat' => '-40.5739500',
                'lon' => '-73.1334800',
                'display_name' => 'Manuel Rodríguez 850, Osorno, Chile',
            ]]),
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson(route('delivery.geocode', ['address' => 'Manuel Rodríguez 850']))
            ->assertOk()
            ->assertJson([
                'latitude' => -40.57395,
                'longitude' => -73.13348,
            ]);

        $this->actingAs($user)
            ->getJson(route('delivery.geocode', ['address' => 'Manuel Rodríguez 850']))
            ->assertOk();

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_contains(
            urldecode($request->url()),
            'Manuel Rodríguez 850, Osorno, Región de Los Lagos, Chile'
        ));
    }
}
