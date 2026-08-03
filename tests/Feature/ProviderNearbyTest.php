<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ProviderNearbyTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function nearby_providers_returns_active_taskers_within_radius(): void
    {
        $client = User::factory()->client()->create([
            'latitude' => 33.5731,
            'longitude' => -7.5898,
        ]);
        Sanctum::actingAs($client);

        $nearTasker = User::factory()->tasker()->create([
            'name' => 'Nearby Tasker',
            'status' => 'active',
            'available' => true,
            'latitude' => 33.5740,
            'longitude' => -7.5902,
        ]);
        User::factory()->tasker()->create([
            'name' => 'Far Tasker',
            'status' => 'active',
            'available' => true,
            'latitude' => 34.0209,
            'longitude' => -6.8416,
        ]);

        $response = $this->getJson('/api/v1/providers/nearby?latitude=33.5731&longitude=-7.5898&radius=5&page=1&per_page=12');

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $nearTasker->id,
            'name' => 'Nearby Tasker',
        ]);
        $response->assertJsonMissing([
            'name' => 'Far Tasker',
        ]);
        $response->assertJsonPath('success', true);
    }

    #[Test]
    public function nearby_providers_uses_authenticated_user_location_when_query_coordinates_are_missing(): void
    {
        $client = User::factory()->client()->create([
            'latitude' => 33.5731,
            'longitude' => -7.5898,
        ]);
        Sanctum::actingAs($client);

        $nearTasker = User::factory()->tasker()->create([
            'name' => 'Fallback Location Tasker',
            'status' => 'active',
            'available' => true,
            'latitude' => 33.5739,
            'longitude' => -7.5891,
        ]);

        $response = $this->getJson('/api/v1/providers/nearby?radius=5&page=1&per_page=12');

        $response->assertOk();
        $response->assertJsonFragment([
            'id' => $nearTasker->id,
            'name' => 'Fallback Location Tasker',
        ]);
    }
}
