<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_token_can_be_issued_with_the_right_credentials(): void
    {
        User::factory()->create(['email' => 'demo@cadence.test', 'password' => 'password']);

        $response = $this->postJson('/api/v1/tokens', [
            'email' => 'demo@cadence.test',
            'password' => 'password',
            'name' => 'laptop',
        ]);

        $response->assertCreated();
        $this->assertStringStartsWith('cad_', $response->json('token'));
        $this->assertSame('Bearer', $response->json('type'));

        // Only the hash is stored, never the token itself.
        $this->assertSame(1, ApiToken::count());
        $this->assertNotSame($response->json('token'), ApiToken::first()->token_hash);
        $this->assertSame(hash('sha256', $response->json('token')), ApiToken::first()->token_hash);
    }

    public function test_a_wrong_password_does_not_issue_a_token(): void
    {
        User::factory()->create(['email' => 'demo@cadence.test', 'password' => 'password']);

        $this->postJson('/api/v1/tokens', ['email' => 'demo@cadence.test', 'password' => 'nope'])
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid credentials.');

        $this->assertSame(0, ApiToken::count());
    }

    public function test_a_missing_token_is_rejected(): void
    {
        $this->getJson('/api/v1/projects')->assertStatus(401);
    }

    public function test_an_unknown_token_is_rejected(): void
    {
        $this->withHeader('Authorization', 'Bearer cad_not-a-real-token')
            ->getJson('/api/v1/projects')
            ->assertStatus(401);
    }

    public function test_an_expired_token_is_rejected(): void
    {
        $user = User::factory()->create();
        [, $plain] = ApiToken::issue($user, 'old', now()->subDay());

        $this->withHeader('Authorization', 'Bearer '.$plain)
            ->getJson('/api/v1/projects')
            ->assertStatus(401);
    }

    public function test_a_token_only_sees_its_own_users_projects(): void
    {
        $owner = User::factory()->create(['email' => 'demo@cadence.test', 'password' => 'password']);
        $other = User::factory()->create();

        $owner->projects()->create(['name' => 'Mine']);
        $other->projects()->create(['name' => 'Theirs']);

        $this->withHeader('Authorization', $this->bearerToken())
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mine');
    }
}
