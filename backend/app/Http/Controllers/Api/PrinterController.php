<?php

namespace App\Http\Controllers\Api;

use App\Enums\PrinterConnectionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\PlateCapacityRequest;
use App\Http\Requests\ProbePrinterRequest;
use App\Printers\PrinterConnectionException;
use App\Printers\PrinterIntegrationService;
use App\Http\Requests\StorePrinterRequest;
use App\Http\Requests\UpdatePrinterRequest;
use App\Http\Resources\PrinterResource;
use App\Models\Material;
use App\Models\Printer;
use App\Services\PlateCapacityCalculator;
use App\Services\PrintJobService;
use App\Support\PrinterModels;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PrinterController extends Controller
{
    /**
     * GET /api/printers?active=1
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $printers = Printer::query()
            ->withCount('printJobs')
            ->when($request->boolean('active'), fn ($q) => $q->active())
            ->orderByDesc('active')
            ->orderBy('name')
            ->get();

        return PrinterResource::collection($printers);
    }

    /**
     * GET /api/printers/models — modelos pré-cadastrados para o formulário.
     */
    public function models(): JsonResponse
    {
        return response()->json(['data' => PrinterModels::all()]);
    }

    public function store(StorePrinterRequest $request): JsonResponse
    {
        $printer = Printer::query()->create($request->printerData());

        return (new PrinterResource($printer->refresh()->loadCount('printJobs')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Printer $printer): PrinterResource
    {
        return new PrinterResource($printer->loadCount('printJobs'));
    }

    public function update(UpdatePrinterRequest $request, Printer $printer): PrinterResource
    {
        $printer->fill($request->printerData());

        // Outra impressora/endereço: a última leitura não vale mais.
        if ($printer->isDirty(['connection_type', 'host', 'port', 'serial_number', 'access_code'])) {
            $printer->forceFill(['last_status' => null, 'last_seen_at' => null, 'last_error' => null]);
        }

        $printer->save();

        return new PrinterResource($printer->refresh()->loadCount('printJobs'));
    }

    /**
     * GET /api/printers/connection-types — tipos de conexão e o que cada um pede.
     */
    public function connectionTypes(): JsonResponse
    {
        return response()->json([
            'data' => array_map(fn (PrinterConnectionType $type) => [
                'value' => $type->value,
                'label' => $type->label(),
                'default_port' => $type->defaultPort(),
                'requires_host' => $type->requiresHost(),
                'requires_serial' => $type->requiresSerial(),
                'requires_access_code' => $type->requiresAccessCode(),
                'help' => $type->help(),
            ], PrinterConnectionType::available()),
        ]);
    }

    /**
     * POST /api/printers/probe — conecta com os dados informados (sem salvar)
     * e devolve a leitura e uma sugestão de cadastro.
     */
    public function probe(ProbePrinterRequest $request, PrinterIntegrationService $integration): JsonResponse
    {
        try {
            $snapshot = $integration->probe($request->connection());
        } catch (PrinterConnectionException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['connection' => [$e->getMessage()]],
            ], 422);
        }

        return response()->json([
            'data' => [
                'status' => $snapshot->toArray(),
                'suggestion' => $integration->suggestion($snapshot),
            ],
        ]);
    }

    /**
     * GET /api/printers/{printer}/status — lê a impressora agora. Se estiver
     * fora do ar responde 200 com online=false (e a última leitura boa).
     */
    public function status(Printer $printer, PrinterIntegrationService $integration): JsonResponse
    {
        if (! $printer->connection_type->connected()) {
            return response()->json(['message' => 'Esta impressora está cadastrada sem conexão.'], 409);
        }

        $snapshot = $integration->refresh($printer);

        return response()->json([
            'data' => [
                'status' => $snapshot->toArray(),
                'last_status' => $printer->last_status,
                'last_seen_at' => $printer->last_seen_at?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Impressoras com histórico de bandejas não podem ser excluídas.
     */
    public function destroy(Printer $printer): JsonResponse
    {
        $jobs = $printer->printJobs()->count();

        if ($jobs > 0) {
            return response()->json([
                'message' => "Esta impressora tem {$jobs} impressão(ões) registrada(s). Desative-a em vez de excluir.",
            ], 409);
        }

        $printer->delete();

        return response()->json(['message' => 'Impressora excluída com sucesso.']);
    }

    /**
     * POST /api/printers/{printer}/capacity — quantas peças cabem na bandeja
     * e, com peso e tempo, a estimativa da bandeja cheia.
     */
    public function capacity(
        PlateCapacityRequest $request,
        Printer $printer,
        PlateCapacityCalculator $calculator,
        PrintJobService $jobs,
    ): JsonResponse {
        $data = $request->validated();

        $capacity = $calculator->calculate(
            $printer,
            (float) $data['width_mm'],
            (float) $data['depth_mm'],
            (float) $data['height_mm'],
            $request->spacing(),
        );

        $plate = null;

        if (isset($data['weight_grams'], $data['print_time_minutes'])) {
            $material = isset($data['material_id']) ? Material::query()->find($data['material_id']) : null;
            $result = $jobs->fullPlate($printer, $capacity, (float) $data['weight_grams'], (int) $data['print_time_minutes'], $material);

            $plate = $result ? [
                'pieces' => $capacity->pieces,
                'grams' => $result->totalGrams,
                'minutes' => $result->minutesUsed,
                'cost' => $result->costs->final,
                'cost_per_piece' => $result->expectedCostPerPiece,
            ] : null;
        }

        return response()->json([
            'data' => [
                'capacity' => $capacity->toArray(),
                'spacing_mm' => $request->spacing(),
                'plate' => $plate,
            ],
        ]);
    }
}
