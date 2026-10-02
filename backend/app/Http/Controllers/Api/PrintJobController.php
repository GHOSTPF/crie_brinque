<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\PreviewPrintJobRequest;
use App\Http\Requests\StorePrintJobRequest;
use App\Http\Requests\UpdatePrintJobRequest;
use App\Http\Resources\PrintJobResource;
use App\Models\PrintJob;
use App\Services\PrintJobService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class PrintJobController extends Controller
{
    public function __construct(private readonly PrintJobService $jobs) {}

    /**
     * GET /api/print-jobs?search=&printer=&product=&status=success|partial|failed&from=&to=
     *
     * "meta.summary" traz os totais (gramas, perdas, custos) das bandejas filtradas.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'printer' => ['nullable', 'integer', 'min:1'],
            'product' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in([PrintJob::SUCCESS, PrintJob::PARTIAL, PrintJob::FAILED])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $jobs = $this->jobs->list([
            'search' => $request->query('search'),
            'printer' => $request->integer('printer') ?: null,
            'product' => $request->integer('product') ?: null,
            'status' => $request->query('status'),
            'from' => $request->query('from'),
            'to' => $request->query('to'),
        ]);

        return PrintJobResource::collection($jobs)->additional([
            'meta' => ['summary' => $this->jobs->summary($jobs)],
        ]);
    }

    /**
     * POST /api/print-jobs/preview — cálculo sem salvar.
     */
    public function preview(PreviewPrintJobRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->jobs->preview($request->validated())->toArray(),
        ]);
    }

    public function store(StorePrintJobRequest $request): JsonResponse
    {
        $job = $this->jobs->create($request->printJobData(), $request->filamentUsages(), $request->user());

        return (new PrintJobResource($job))
            ->response()
            ->setStatusCode(201);
    }

    public function show(PrintJob $printJob): PrintJobResource
    {
        return new PrintJobResource($printJob->load(PrintJob::RELATIONS));
    }

    public function update(UpdatePrintJobRequest $request, PrintJob $printJob): PrintJobResource
    {
        return new PrintJobResource($this->jobs->update($printJob, $request->printJobData(), $request->filamentUsages(), $request->user()));
    }

    /**
     * Exclui a bandeja e devolve o filamento baixado ao estoque.
     */
    public function destroy(Request $request, PrintJob $printJob): JsonResponse
    {
        $this->jobs->delete($printJob, $request->user());

        return response()->json(['message' => 'Impressão excluída. O filamento voltou para o estoque.']);
    }
}
