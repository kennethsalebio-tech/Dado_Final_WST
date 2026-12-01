<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_the_api_uses_a_consistent_response_envelope(): void
    {
        $this->getJson('/api/ping')
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'RSVP Finance API is running.',
                'data' => [
                    'status' => 'ok',
                ],
            ]);
    }
}
