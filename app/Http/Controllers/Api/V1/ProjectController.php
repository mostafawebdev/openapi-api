<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Project::STATUSES)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $projects = $request->user()->projects()
            ->withCount('tasks')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate($filters['per_page'] ?? 15);

        return ProjectResource::collection($projects);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $project = $request->user()->projects()->create($data);
        $project->loadCount('tasks');

        return (new ProjectResource($project))->response()->setStatusCode(201);
    }

    public function show(Request $request, int $project): ProjectResource
    {
        return new ProjectResource($this->find($request, $project));
    }

    public function update(Request $request, int $project): ProjectResource
    {
        $model = $this->find($request, $project);
        $model->update($this->validated($request, partial: true));

        return new ProjectResource($model->loadCount('tasks'));
    }

    public function destroy(Request $request, int $project): JsonResponse
    {
        $this->find($request, $project)->delete();

        return response()->json(null, 204);
    }

    private function find(Request $request, int $id): Project
    {
        $project = $request->user()->projects()->withCount('tasks')->find($id);

        abort_if($project === null, 404, 'Project not found.');

        return $project;
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'status' => ['sometimes', Rule::in(Project::STATUSES)],
            'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ]);
    }
}
