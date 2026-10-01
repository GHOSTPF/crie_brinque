<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProjectFilterRequest;
use App\Http\Resources\ProjectResource;
use App\Services\DashboardService;
use App\Services\ProjectService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboard,
        private readonly ProjectService $projects,
    ) {}

    /**
     * GET /api/dashboard?search=&material=&status=
     *
     * "statistics" considera todos os projetos do usuário; "projects"
     * respeita os filtros informados.
     */
    public function __invoke(ProjectFilterRequest $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'statistics' => $this->dashboard->statistics($user),
            'projects' => ProjectResource::collection(
                $this->projects->list($user, $request->filters())
            )->resolve($request),
        ]);
    }
}
