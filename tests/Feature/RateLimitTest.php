<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SpecValidator;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_token_gets_sixty_requests_a_minute(): void
    {
        User::factory()->create(['email' => 'demo@cadence.test', 'password' => 'password']);
        $token = $this->bearerToken();

        for ($i = 1; $i <= 60; $i++) {
            $this->withHeader('Authorization', $token)->getJson('/api/v1/projects')->assertOk();
        }

        $blocked = $this->withHeader('Authorization', $token)->getJson('/api/v1/projects');

        $blocked->assertStatus(429);
        $this->assertNotNull($blocked->headers->get('Retry-After'));
        $this->assertSame('60', $blocked->headers->get('X-RateLimit-Limit'));

        app(SpecValidator::class)->assertResponseMatches($blocked, 'GET', '/projects', 429);
    }

    public function test_issuing_tokens_is_limited_to_five_a_minute(): void
    {
        User::factory()->create(['email' => 'demo@cadence.test', 'password' => 'password']);

        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/v1/tokens', ['email' => 'demo@cadence.test', 'password' => 'password'])->assertCreated();
        }

        $this->postJson('/api/v1/tokens', ['email' => 'demo@cadence.test', 'password' => 'password'])->assertStatus(429);
    }
}
