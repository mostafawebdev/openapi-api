<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_moving_a_task_to_done_stamps_the_completion_time(): void
    {
        [, $task] = $this->fixture();

        $this->withHeader('Authorization', $this->bearerToken())
            ->patchJson("/api/v1/tasks/{$task->id}", ['status' => 'done'])
            ->assertOk()
            ->assertJsonPath('data.status', 'done');

        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_moving_it_back_clears_the_completion_time(): void
    {
        [, $task] = $this->fixture();
        $task->update(['status' => 'done', 'completed_at' => now()]);

        $this->withHeader('Authorization', $this->bearerToken())
            ->patchJson("/api/v1/tasks/{$task->id}", ['status' => 'doing'])
            ->assertOk();

        $this->assertNull($task->fresh()->completed_at);
    }

    public function test_tasks_can_be_filtered_by_status(): void
    {
        [$project] = $this->fixture();
        $project->tasks()->create(['title' => 'Todo thing', 'status' => 'todo']);
        $project->tasks()->create(['title' => 'Doing thing', 'status' => 'doing']);

        $this->withHeader('Authorization', $this->bearerToken())
            ->getJson("/api/v1/projects/{$project->id}/tasks?status=doing")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Doing thing');
    }

    public function test_another_users_task_is_not_found(): void
    {
        User::factory()->create(['email' => 'demo@cadence.test', 'password' => 'password']);
        $other = User::factory()->create();
        $task = $other->projects()->create(['name' => 'Not mine'])->tasks()->create(['title' => 'Hidden']);

        $this->withHeader('Authorization', $this->bearerToken())
            ->getJson("/api/v1/tasks/{$task->id}")
            ->assertStatus(404)
            ->assertJsonPath('message', 'Task not found.');
    }

    public function test_deleting_a_project_deletes_its_tasks(): void
    {
        [$project] = $this->fixture();

        $this->withHeader('Authorization', $this->bearerToken())
            ->deleteJson("/api/v1/projects/{$project->id}")
            ->assertStatus(204);

        $this->assertSame(0, Task::count());
    }

    public function test_per_page_is_capped(): void
    {
        $this->fixture();

        $this->withHeader('Authorization', $this->bearerToken())
            ->getJson('/api/v1/projects?per_page=500')
            ->assertStatus(422);
    }

    /** @return array{0: Project, 1: Task} */
    private function fixture(): array
    {
        $user = User::factory()->create(['email' => 'demo@cadence.test', 'password' => 'password']);
        $project = Project::factory()->create(['user_id' => $user->id]);
        $task = $project->tasks()->create(['title' => 'Ship it']);

        return [$project, $task];
    }
}
