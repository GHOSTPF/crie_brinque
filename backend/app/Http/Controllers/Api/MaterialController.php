<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMaterialRequest;
use App\Http\Requests\UpdateMaterialRequest;
use App\Http\Resources\MaterialResource;
use App\Models\Material;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MaterialController extends Controller
{
    /**
     * GET /api/materials?active=1
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $materials = Material::query()
            ->withCount('projects')
            ->when($request->boolean('active'), fn ($query) => $query->active())
            ->orderBy('name')
            ->get();

        return MaterialResource::collection($materials);
    }

    public function store(StoreMaterialRequest $request): JsonResponse
    {
        $material = Material::query()->create($request->validated());

        return (new MaterialResource($material->loadCount('projects')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Material $material): MaterialResource
    {
        return new MaterialResource($material->loadCount('projects'));
    }

    public function update(UpdateMaterialRequest $request, Material $material): MaterialResource
    {
        $material->update($request->validated());

        return new MaterialResource($material->loadCount('projects'));
    }

    /**
     * Materiais em uso não podem ser excluídos (FK restrita); sugerimos desativá-los.
     */
    public function destroy(Material $material): JsonResponse
    {
        $inUse = $material->projects()->count();

        if ($inUse > 0) {
            return response()->json([
                'message' => "Este material está em uso por {$inUse} projeto(s). Desative-o em vez de excluir.",
            ], 409);
        }

        $material->delete();

        return response()->json(['message' => 'Material excluído com sucesso.']);
    }
}
