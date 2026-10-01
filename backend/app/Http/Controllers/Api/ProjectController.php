<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PreviewProjectCostRequest;
use App\Http\Requests\ProjectFilterRequest;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends Controller
{
    public function __construct(private readonly ProjectService $projects) {}

    /**
     * GET /api/projects?search=&material=&status=
     */
    public function index(ProjectFilterRequest $request): AnonymousResourceCollection
    {
        return ProjectResource::collection(
            $this->projects->list($request->user(), $request->filters())
        );
    }

    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = $this->projects->create($request->user(), $request->validated());

        return (new ProjectResource($project))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Project $project): ProjectResource
    {
        $this->authorize('view', $project);

        return new ProjectResource($project->load('material'));
    }

    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        return new ProjectResource(
            $this->projects->update($project, $request->validated())
        );
    }

    public function destroy(Project $project): JsonResponse
    {
        $this->authorize('delete', $project);

        $this->projects->delete($project);

        return response()->json(['message' => 'Projeto excluído com sucesso.']);
    }

    /**
     * POST /api/projects/preview — calcula os custos de dados ainda não salvos.
     */
    public function preview(PreviewProjectCostRequest $request): JsonResponse
    {
        $breakdown = $this->projects->preview($request->validated());

        return response()->json([
            'data' => [
                'costs' => $breakdown->toArray(),
                'applied_parameters' => $breakdown->appliedParameters(),
            ],
        ]);
    }
}
