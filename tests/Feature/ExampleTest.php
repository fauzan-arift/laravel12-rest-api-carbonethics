<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Verify the API health check endpoint responds correctly.
     */
    public function test_the_application_is_up(): void
    {
        $response = $this->getJson('/up');

        $response->assertStatus(200);
    }
}
