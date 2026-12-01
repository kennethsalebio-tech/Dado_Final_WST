<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_requests_return_the_error_envelope(): void
    {
        $this->getJson('/api/v1/events')
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'unauthenticated')
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_missing_resources_return_the_error_envelope(): void
    {
        $this->actingAs(User::factory()->create(), 'jwt')
            ->getJson('/api/v1/events/999')
            ->assertNotFound()
            ->assertJsonPath('code', 'not_found')
            ->assertJsonPath('message', 'Resource not found.');
    }

    public function test_authorization_failures_return_the_error_envelope(): void
    {
        $event = Event::factory()->create();

        $this->actingAs(User::factory()->create(), 'jwt')
            ->patchJson("/api/v1/events/{$event->id}", ['budget' => 1])
            ->assertForbidden()
            ->assertJsonPath('code', 'forbidden')
            ->assertJsonPath('message', 'This action is unauthorized.');
    }

    public function test_validation_failures_include_field_errors(): void
    {
        $this->actingAs(User::factory()->create(), 'jwt')
            ->postJson('/api/v1/events', ['name' => 'Incomplete'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonPath('message', 'The given data was invalid.')
            ->assertJsonStructure(['errors' => ['location', 'starts_at', 'budget']]);
    }

    public function test_unsupported_methods_return_the_error_envelope(): void
    {
        $this->patchJson('/api/v1/ping')
            ->assertStatus(405)
            ->assertJsonPath('code', 'method_not_allowed');
    }

    public function test_unexpected_failures_do_not_leak_internal_details(): void
    {
        Route::get('/api/v1/boom', fn () => throw new RuntimeException('Database password leaked'));

        $this->getJson('/api/v1/boom')
            ->assertStatus(500)
            ->assertJsonPath('code', 'server_error')
            ->assertJsonPath('message', 'An unexpected error occurred.')
            ->assertJsonMissingPath('exception');
    }
}
