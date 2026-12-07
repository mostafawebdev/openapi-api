<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SpecValidator;
use Tests\TestCase;

/**
 * Every response the API sends is checked against openapi.yaml.
 */
class ContractTest extends TestCase
{
    use RefreshDatabase;

    private SpecValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = app(SpecValidator::class);
        User::factory()->create(['email' => 'demo@cadence.test', 'password' => 'password']);
    }

    public function test_the_whole_documented_surface_round_trips(): void
    {
        $issued = $this->postJson('/api/v1/tokens', ['email' => 'demo@cadence.test', 'password' => 'password']);
        $this->validator->assertResponseMatches($issued, 'POST', '/tokens', 201);
        $token = 'Bearer '.$issued->json('token');

        $this->validator->assertResponseMatches(
            $this->withHeader('Authorization', $token)->getJson('/api/v1/projects'),
            'GET', '/projects', 200,
        );

        $create = $this->withHeader('Authorization', $token)->postJson('/api/v1/projects', [
            'name' => 'Website rebuild',
            'description' => 'Five templates on a new stack.',
            'due_date' => '2027-01-31',
        ]);
        $this->validator->assertResponseMatches($create, 'POST', '/projects', 201);
        $projectId = $create->json('data.id');

        $this->validator->assertResponseMatches(
            $this->withHeader('Authorization', $token)->getJson("/api/v1/projects/{$projectId}"),
            'GET', '/projects/{project}', 200,
        );

        $this->validator->assertResponseMatches(
            $this->withHeader('Authorization', $token)->patchJson("/api/v1/projects/{$projectId}", ['status' => 'paused']),
            'PATCH', '/projects/{project}', 200,
        );

        $this->validator->assertResponseMatches(
            $this->withHeader('Authorization', $token)->getJson("/api/v1/projects/{$projectId}/tasks"),
            'GET', '/projects/{project}/tasks', 200,
        );

        $task = $this->withHeader('Authorization', $token)->postJson("/api/v1/projects/{$projectId}/tasks", [
            'title' => 'Audit the current templates',
            'priority' => 'high',
        ]);
        $this->validator->assertResponseMatches($task, 'POST', '/projects/{project}/tasks', 201);
        $taskId = $task->json('data.id');

        $this->validator->assertResponseMatches(
            $this->withHeader('Authorization', $token)->getJson("/api/v1/tasks/{$taskId}"),
            'GET', '/tasks/{task}', 200,
        );

        $this->validator->assertResponseMatches(
            $this->withHeader('Authorization', $token)->patchJson("/api/v1/tasks/{$taskId}", ['status' => 'done']),
            'PATCH', '/tasks/{task}', 200,
        );

        $this->validator->assertResponseMatches(
            $this->withHeader('Authorization', $token)->deleteJson("/api/v1/tasks/{$taskId}"),
            'DELETE', '/tasks/{task}', 204,
        );

        $this->validator->assertResponseMatches(
            $this->withHeader('Authorization', $token)->deleteJson("/api/v1/projects/{$projectId}"),
            'DELETE', '/projects/{project}', 204,
        );
    }

    public function test_error_responses_match_the_document(): void
    {
        $token = $this->bearerToken();

        $this->validator->assertResponseMatches($this->getJson('/api/v1/projects'), 'GET', '/projects', 401);

        $this->validator->assertResponseMatches(
            $this->withHeader('Authorization', $token)->getJson('/api/v1/projects/999'),
            'GET', '/projects/{project}', 404,
        );

        $this->validator->assertResponseMatches(
            $this->withHeader('Authorization', $token)->postJson('/api/v1/projects', ['name' => '']),
            'POST', '/projects', 422,
        );

        $this->validator->assertResponseMatches(
            $this->postJson('/api/v1/tokens', ['email' => 'demo@cadence.test', 'password' => 'wrong']),
            'POST', '/tokens', 401,
        );
    }
}
