<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFilamentRequest;
use App\Http\Requests\UpdateFilamentRequest;
use App\Http\Resources\FilamentMovementResource;
use App\Http\Resources\FilamentResource;
use App\Models\Filament;
use App\Services\FilamentStockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FilamentController extends Controller
{
    public function __construct(private readonly FilamentStockService $stock) {}

    /**
     * GET /api/filaments?search=&material=
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'material' => ['nullable', 'integer', 'min:1'],
        ]);

        $filaments = Filament::query()
            ->with('material')
            ->search($request->query('search'))
            ->when($request->query('material'), fn ($q, $material) => $q->where('material_id', (int) $material))
            ->orderBy('name')
            ->orderBy('color_name')
            ->get();

        return FilamentResource::collection($filaments);
    }

    public function store(StoreFilamentRequest $request): JsonResponse
    {
        $filament = DB::transaction(function () use ($request) {
            $filament = Filament::query()->create($request->filamentData());

            if ($filament->totalGrams() > 0) {
                $this->stock->record($filament, $filament->totalGrams(), 'Estoque inicial', $request->user());
            }

            return $filament;
        });

        return (new FilamentResource($filament->refresh()->load('material')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Filament $filament): FilamentResource
    {
        return new FilamentResource($filament->load('material'));
    }

    /**
     * Mudanças de rolos/peso feitas no cadastro também entram no histórico.
     */
    public function update(UpdateFilamentRequest $request, Filament $filament): FilamentResource
    {
        DB::transaction(function () use ($request, $filament) {
            $before = $filament->totalGrams();
            $filament->update($request->filamentData());
            $difference = round($filament->totalGrams() - $before, 2);

            if ($difference != 0) {
                $this->stock->record($filament, $difference, 'Correção no cadastro', $request->user());
            }
        });

        return new FilamentResource($filament->refresh()->load('material'));
    }

    /**
     * POST /api/filaments/{filament}/adjust — soma/subtrai rolos fechados.
     */
    public function adjust(Request $request, Filament $filament): FilamentResource
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'not_in:0', 'min:-100000', 'max:100000'],
        ]);

        $this->stock->adjustSpools($filament, (int) $validated['quantity'], $request->user());

        return new FilamentResource($filament->refresh()->load('material'));
    }

    /**
     * GET /api/filaments/{filament}/movements — últimas 100 movimentações.
     */
    public function movements(Filament $filament): AnonymousResourceCollection
    {
        return FilamentMovementResource::collection(
            $filament->movements()->with('user')->latest('id')->limit(100)->get()
        );
    }

    public function destroy(Filament $filament): JsonResponse
    {
        $filament->delete();

        return response()->json(['message' => 'Filamento excluído com sucesso.']);
    }
}
