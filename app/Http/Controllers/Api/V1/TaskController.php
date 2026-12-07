<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function index(Request $request, int $project): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Task::STATUSES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $tasks = $this->project($request, $project)->tasks()
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByRaw("case status when 'doing' then 0 when 'todo' then 1 else 2 end")
            ->orderByDesc('created_at')
            ->paginate($filters['per_page'] ?? 15);

        return TaskResource::collection($tasks);
    }

    public function store(Request $request, int $project): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(Task::STATUSES)],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ]);

        $task = $this->project($request, $project)->tasks()->create($data);

        return (new TaskResource($task))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $task): TaskResource
    {
        return new TaskResource($this->find($request, $task));
    }

    public function update(Request $request, int $task): TaskResource
    {
        $model = $this->find($request, $task);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:160'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(Task::STATUSES)],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ]);

        if (($data['status'] ?? null) === 'done' && $model->completed_at === null) {
            $data['completed_at'] = now();
        }

        if (isset($data['status']) && $data['status'] !== 'done') {
            $data['completed_at'] = null;
        }

        $model->update($data);

        return new TaskResource($model);
    }

    public function destroy(Request $request, int $task): JsonResponse
    {
        $this->find($request, $task)->delete();

        return response()->json(null, 204);
    }

    private function project(Request $request, int $id): Project
    {
        $project = $request->user()->projects()->find($id);

        abort_if($project === null, 404, 'Project not found.');

        return $project;
    }

    private function find(Request $request, int $id): Task
    {
        $task = Task::whereHas('project', fn ($query) => $query->where('user_id', $request->user()->id))
            ->find($id);

        abort_if($task === null, 404, 'Task not found.');

        return $task;
    }
}
