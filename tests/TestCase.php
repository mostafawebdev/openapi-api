<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Rate limit counters live in the cache; start every test at zero.
        Cache::flush();
    }

    /** A signed-in API client: returns the Authorization header value. */
    protected function bearerToken(string $email = 'demo@cadence.test'): string
    {
        $response = $this->postJson('/api/v1/tokens', [
            'email' => $email,
            'password' => 'password',
        ]);

        return 'Bearer '.$response->json('token');
    }
}
