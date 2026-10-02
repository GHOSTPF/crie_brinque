<?php

namespace App\Services;

use App\Models\Filament;
use App\Models\Material;
use App\Models\Printer;
use App\Models\PrintJob;
use App\Models\PrintJobFilament;
use App\Models\User;
use App\Support\PlateCapacity;
use App\Support\PrintJobInput;
use App\Support\PrintJobResult;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Casos de uso das bandejas impressas: consulta, prévia, resumo de perdas e
 * estimativa de bandeja cheia.
 */
class PrintJobService
{
    public function __construct(
        private readonly PrintJobCalculator $calculator,
        private readonly SettingsService $settings,
        private readonly FilamentStockService $stock,
    ) {}

    /**
     * @param  array{search?: ?string, printer?: ?int, product?: ?int, status?: ?string, from?: ?string, to?: ?string}  $filters
     * @return Collection<int, PrintJob>
     */
    public function list(array $filters = []): Collection
    {
        return PrintJob::query()
            ->with(PrintJob::RELATIONS)
            ->search($filters['search'] ?? null)
            ->when($filters['printer'] ?? null, fn ($q, $printer) => $q->where('printer_id', $printer))
            ->when($filters['product'] ?? null, fn ($q, $product) => $q->where('product_id', $product))
            ->ofStatus($filters['status'] ?? null)
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->whereDate('printed_at', '>=', $from))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->whereDate('printed_at', '<=', $to))
            ->orderByDesc('printed_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Cria a bandeja e dá baixa no estoque de filamento, tudo ou nada.
     *
     * @param  array<string, mixed>  $data
     * @param  list<array{filament_id: int, grams: float|null}>|null  $filaments  null/[] = sem baixa
     */
    public function create(array $data, ?array $filaments = null, ?User $user = null): PrintJob
    {
        return DB::transaction(function () use ($data, $filaments, $user) {
            $job = PrintJob::query()->create($data);
            $this->syncFilaments($this->fresh($job), $filaments ?? [], $user);

            return $this->fresh($job);
        });
    }

    /**
     * Atualiza a bandeja e refaz a baixa (estorna a antiga, lança a nova).
     *
     * @param  array<string, mixed>  $data
     * @param  list<array{filament_id: int, grams: float|null}>|null  $filaments  null = manter os filamentos atuais
     */
    public function update(PrintJob $job, array $data, ?array $filaments = null, ?User $user = null): PrintJob
    {
        return DB::transaction(function () use ($job, $data, $filaments, $user) {
            $job->update($data);
            $job = $this->fresh($job);

            $filaments ??= $job->filamentUsages
                ->filter(fn (PrintJobFilament $usage) => $usage->filament_id !== null)
                ->map(fn (PrintJobFilament $usage) => [
                    'filament_id' => $usage->filament_id,
                    'grams' => $usage->auto ? null : (float) $usage->grams,
                ])
                ->values()
                ->all();

            $this->syncFilaments($job, $filaments, $user);

            return $this->fresh($job);
        });
    }

    /**
     * Exclui a bandeja devolvendo o filamento ao estoque.
     */
    public function delete(PrintJob $job, ?User $user = null): void
    {
        DB::transaction(function () use ($job, $user) {
            $this->syncFilaments($this->fresh($job), [], $user, 'Estorno: impressão excluída');
            $job->delete();
        });
    }

    /**
     * Faz o estoque refletir os filamentos da bandeja. Entrada sem gramas
     * (no máximo uma) recebe o restante do total gasto. Se nada mudou, não
     * mexe no estoque nem gera histórico.
     *
     * @param  list<array{filament_id: int, grams: float|null}>  $filaments
     *
     * @throws ValidationException filamento insuficiente ou soma maior que o total.
     */
    private function syncFilaments(PrintJob $job, array $filaments, ?User $user, string $refundReason = 'Estorno: impressão editada'): void
    {
        $total = $this->result($job)->totalGrams;
        $wanted = $this->distribute($filaments, $total);

        $current = $job->filamentUsages
            ->filter(fn (PrintJobFilament $usage) => $usage->filament_id !== null)
            ->map(fn (PrintJobFilament $usage) => [
                'filament_id' => $usage->filament_id,
                'grams' => (float) $usage->grams,
                'auto' => $usage->auto,
            ])
            ->values()
            ->all();

        if (self::sameUsages($current, $wanted)) {
            return;
        }

        // Bloqueia sempre na mesma ordem (id) para evitar deadlock entre requisições.
        $ids = collect([...$current, ...$wanted])->pluck('filament_id')->unique()->sort()->values();
        $filamentsById = Filament::query()->whereKey($ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

        foreach ($current as $usage) {
            if ($filament = $filamentsById->get($usage['filament_id'])) {
                $this->stock->change($filament, $usage['grams'], $refundReason.' #'.$job->id, $user, $job);
            }
        }

        $job->filamentUsages()->delete();

        foreach ($wanted as $index => $usage) {
            $filament = $filamentsById->get($usage['filament_id']);

            if (! $filament || $usage['grams'] <= 0) {
                continue;
            }

            $this->stock->change($filament, -$usage['grams'], 'Impressão #'.$job->id.': '.$job->name, $user, $job, "filaments.{$index}.grams");

            $job->filamentUsages()->create([
                'filament_id' => $filament->id,
                'grams' => $usage['grams'],
                'auto' => $usage['auto'],
            ]);
        }

        $job->unsetRelation('filamentUsages');
    }

    /**
     * Gramas de cada filamento: as informadas e, para a entrada sem gramas,
     * o restante do total da bandeja.
     *
     * @param  list<array{filament_id: int, grams: float|null}>  $filaments
     * @return list<array{filament_id: int, grams: float, auto: bool}>
     */
    private function distribute(array $filaments, float $total): array
    {
        $explicit = 0;
        foreach ($filaments as $usage) {
            $explicit += (int) round((float) ($usage['grams'] ?? 0) * 100);
        }

        $remainder = (int) round($total * 100) - $explicit;
        $result = [];

        foreach ($filaments as $index => $usage) {
            $auto = $usage['grams'] === null;

            if ($auto && $remainder <= 0) {
                throw ValidationException::withMessages([
                    "filaments.{$index}.grams" => 'Os outros filamentos já somam o total gasto na bandeja ('.number_format($total, 2, ',', '.').' g). Informe as gramas deste.',
                ]);
            }

            $result[] = [
                'filament_id' => (int) $usage['filament_id'],
                'grams' => $auto ? $remainder / 100 : round((float) $usage['grams'], 2),
                'auto' => $auto,
            ];
        }

        return $result;
    }

    /**
     * @param  list<array{filament_id: int, grams: float, auto: bool}>  $a
     * @param  list<array{filament_id: int, grams: float, auto: bool}>  $b
     */
    private static function sameUsages(array $a, array $b): bool
    {
        $key = fn (array $usages) => collect($usages)
            ->map(fn ($u) => $u['filament_id'].':'.(int) round($u['grams'] * 100).':'.(int) $u['auto'])
            ->sort()
            ->values()
            ->all();

        return $key($a) === $key($b);
    }

    public function result(PrintJob $job): PrintJobResult
    {
        return $this->calculator->forPrintJob($job, $this->settings->parameters());
    }

    /**
     * Cálculo de uma bandeja ainda não salva.
     *
     * @param  array<string, mixed>  $data  dados validados (PreviewPrintJobRequest)
     */
    public function preview(array $data): PrintJobResult
    {
        $printer = Printer::query()->findOrFail($data['printer_id']);
        $material = isset($data['material_id']) ? Material::query()->find($data['material_id']) : null;

        return $this->calculator->calculate(new PrintJobInput(
            piecesPlanned: (int) $data['pieces_planned'],
            piecesOk: (int) $data['pieces_ok'],
            gramsPerPiece: (float) $data['grams_per_piece'],
            printTimeMinutes: (int) $data['print_time_minutes'],
            wasteGrams: (float) ($data['waste_grams'] ?? 0),
            colorChanges: (int) ($data['color_changes'] ?? 0),
            purgeGramsPerChange: (float) $printer->purge_grams_per_change,
            progressPercent: (int) ($data['progress_percent'] ?? 100),
            materialPricePerKg: $material?->price_per_kg !== null ? (float) $material->price_per_kg : null,
            printerPowerWatts: $printer->power_watts !== null ? (float) $printer->power_watts : null,
            printerHourlyRate: $printer->hourly_rate !== null ? (float) $printer->hourly_rate : null,
        ), $this->settings->parameters());
    }

    /**
     * Estimativa da bandeja cheia (todas as peças boas, sem trocas de cor).
     * O tempo é o tempo de uma peça × quantidade — no fatiador costuma sair
     * um pouco menor, porque aquecimento e calibração acontecem uma vez só.
     */
    public function fullPlate(Printer $printer, PlateCapacity $capacity, float $weightGrams, int $minutes, ?Material $material): ?PrintJobResult
    {
        if ($capacity->pieces < 1) {
            return null;
        }

        return $this->calculator->calculate(new PrintJobInput(
            piecesPlanned: $capacity->pieces,
            piecesOk: $capacity->pieces,
            gramsPerPiece: $weightGrams,
            printTimeMinutes: $minutes * $capacity->pieces,
            materialPricePerKg: $material?->price_per_kg !== null ? (float) $material->price_per_kg : null,
            printerPowerWatts: $printer->power_watts !== null ? (float) $printer->power_watts : null,
            printerHourlyRate: $printer->hourly_rate !== null ? (float) $printer->hourly_rate : null,
        ), $this->settings->parameters());
    }

    /**
     * Totais de um conjunto de bandejas e o mesmo resumo por impressora.
     *
     * @param  Collection<int, PrintJob>  $jobs  com printer e material carregados
     * @return array{totals: array<string, int|float|null>, printers: list<array<string, mixed>>}
     */
    public function summary(Collection $jobs): array
    {
        $totals = self::emptyTotals();
        $byPrinter = [];

        foreach ($jobs as $job) {
            $result = $this->result($job);

            self::accumulate($totals, $job, $result);

            $byPrinter[$job->printer_id] ??= ['id' => $job->printer_id, 'name' => $job->printer->name, ...self::emptyTotals()];
            self::accumulate($byPrinter[$job->printer_id], $job, $result);
        }

        $printers = array_map(self::finish(...), array_values($byPrinter));
        usort($printers, fn ($a, $b) => $b['loss_cost'] <=> $a['loss_cost'] ?: strcmp($a['name'], $b['name']));

        return [
            'totals' => self::finish($totals),
            'printers' => $printers,
        ];
    }

    /**
     * @return array<string, int>
     */
    private static function emptyTotals(): array
    {
        return [
            'jobs' => 0,
            'jobs_success' => 0,
            'jobs_partial' => 0,
            'jobs_failed' => 0,
            'pieces_planned' => 0,
            'pieces_ok' => 0,
            'minutes' => 0,
            // Gramas e dinheiro acumulados em centésimos (inteiros) para não
            // propagar erro de ponto flutuante.
            'total_grams' => 0,
            'good_grams' => 0,
            'failed_grams' => 0,
            'purge_grams' => 0,
            'waste_grams' => 0,
            'lost_grams' => 0,
            'total_cost' => 0,
            'loss_cost' => 0,
            'lost_filament_cost' => 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $totals
     */
    private static function accumulate(array &$totals, PrintJob $job, PrintJobResult $result): void
    {
        $cents = fn (float $value): int => (int) round($value * 100);

        $totals['jobs']++;
        $totals['jobs_'.$result->status]++;
        $totals['pieces_planned'] += $job->pieces_planned;
        $totals['pieces_ok'] += $job->pieces_ok;
        $totals['minutes'] += $result->minutesUsed;
        $totals['total_grams'] += $cents($result->totalGrams);
        $totals['good_grams'] += $cents($result->goodGrams);
        $totals['failed_grams'] += $cents($result->failedGrams);
        $totals['purge_grams'] += $cents($result->purgeGrams);
        $totals['waste_grams'] += $cents($result->wasteGrams);
        $totals['lost_grams'] += $cents($result->lostGrams);
        $totals['total_cost'] += $cents($result->costs->final);
        $totals['loss_cost'] += $cents($result->lossCost);
        $totals['lost_filament_cost'] += $cents($result->lostFilamentCost);
    }

    /**
     * @param  array<string, mixed>  $totals
     * @return array<string, mixed>
     */
    private static function finish(array $totals): array
    {
        foreach (['total_grams', 'good_grams', 'failed_grams', 'purge_grams', 'waste_grams', 'lost_grams', 'total_cost', 'loss_cost', 'lost_filament_cost'] as $key) {
            $totals[$key] /= 100;
        }

        $totals['pieces_failed'] = $totals['pieces_planned'] - $totals['pieces_ok'];
        $totals['success_rate'] = $totals['jobs'] > 0 ? round($totals['jobs_success'] / $totals['jobs'] * 100, 1) : null;
        $totals['piece_success_rate'] = $totals['pieces_planned'] > 0 ? round($totals['pieces_ok'] / $totals['pieces_planned'] * 100, 1) : null;
        $totals['efficiency_percent'] = $totals['total_grams'] > 0 ? round($totals['good_grams'] / $totals['total_grams'] * 100, 1) : null;
        $totals['cost_per_good_piece'] = $totals['pieces_ok'] > 0 ? PrintCostCalculator::money($totals['total_cost'] / $totals['pieces_ok']) : null;

        return $totals;
    }

    private function fresh(PrintJob $job): PrintJob
    {
        return $job->refresh()->load(PrintJob::RELATIONS);
    }
}
