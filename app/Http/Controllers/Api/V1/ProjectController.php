<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Seo\Project;
use App\Http\Controllers\Controller;
use App\Http\Requests\Project\CreateProjectRequest;
use App\Http\Requests\Project\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;

class ProjectController extends Controller
{
    public function index(): ResourceCollection
    {
        $projects = Project::with('creator')->get();

        return ProjectResource::collection($projects);
    }

    public function store(CreateProjectRequest $request): ProjectResource
    {
        $project = Project::create(array_merge(
            $request->validated(),
            ['created_by' => auth()->id()]
        ));

        return new ProjectResource($project->load('creator'));
    }

    public function show(int $id): ProjectResource
    {
        $project = Project::with(['creator', 'domains'])->findOrFail($id);

        return new ProjectResource($project);
    }

    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        $project->update($request->validated());

        return new ProjectResource($project->load('creator'));
    }

    public function destroy(Project $project): JsonResponse
    {
        $project->delete();

        return response()->json(['message' => 'Проект удалён'], 200);
    }
}
