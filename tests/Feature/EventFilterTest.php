<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_events_can_be_filtered_by_status(): void
    {
        $user = User::factory()->create();
        Event::factory()->for($user)->create(['name' => 'Draft event']);
        Event::factory()->for($user)->published()->create(['name' => 'Live event']);

        $this->actingAs($user, 'jwt')
            ->getJson('/api/v1/events?filter[status]=published')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Live event');
    }

    public function test_events_can_be_searched_by_name(): void
    {
        $user = User::factory()->create();
        Event::factory()->for($user)->create(['name' => 'Gala Night']);
        Event::factory()->for($user)->create(['name' => 'Beach Party']);

        $this->actingAs($user, 'jwt')
            ->getJson('/api/v1/events?filter[name]=Gala')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Gala Night');
    }

    public function test_events_can_be_filtered_by_budget_range(): void
    {
        $user = User::factory()->create();
        Event::factory()->for($user)->create(['name' => 'Small', 'budget' => 5000]);
        Event::factory()->for($user)->create(['name' => 'Large', 'budget' => 50000]);

        $this->actingAs($user, 'jwt')
            ->getJson('/api/v1/events?filter[min_budget]=10000&filter[max_budget]=100000')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Large');
    }

    public function test_events_can_be_filtered_by_date_and_upcoming(): void
    {
        $user = User::factory()->create();
        Event::factory()->for($user)->create([
            'name' => 'Past',
            'starts_at' => now()->subWeek(),
        ]);
        Event::factory()->for($user)->published()->create([
            'name' => 'Future',
            'starts_at' => now()->addWeek(),
        ]);

        $this->actingAs($user, 'jwt')
            ->getJson('/api/v1/events?filter[upcoming]=true&filter[status]=published')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Future');
    }

    public function test_invalid_filter_values_are_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'jwt')
            ->getJson('/api/v1/events?filter[status]=party')
            ->assertUnprocessable();

        $this->actingAs($user, 'jwt')
            ->getJson('/api/v1/events?filter[min_budget]=100&filter[max_budget]=50')
            ->assertUnprocessable();
    }
}
