<?php

namespace App\Http\Resources;

use App\Models\PrintJob;
use App\Services\PrintJobService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin PrintJob
 */
class PrintJobResource extends JsonResource
{
    /**
     * Requer printer, product e material carregados.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $result = app(PrintJobService::class)->result($this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'printed_at' => $this->printed_at->toDateString(),
            'printer_id' => $this->printer_id,
            'printer' => [
                'id' => $this->printer->id,
                'name' => $this->printer->name,
                'purge_grams_per_change' => (float) $this->printer->purge_grams_per_change,
            ],
            'product_id' => $this->product_id,
            'product' => $this->product ? [
                'id' => $this->product->id,
                'name' => $this->product->name,
            ] : null,
            'material_id' => $this->material_id,
            'material' => $this->material ? [
                'id' => $this->material->id,
                'name' => $this->material->name,
                'color' => $this->material->color,
            ] : null,
            // Filamentos baixados do estoque (auto = recebeu o restante do total).
            'filaments' => $this->filamentUsages->map(fn ($usage) => [
                'filament_id' => $usage->filament_id,
                'name' => $usage->filament ? $usage->filament->name.' · '.$usage->filament->color_name : 'Filamento excluído',
                'color_hex' => $usage->filament?->color_hex,
                'grams' => (float) $usage->grams,
                'auto' => (bool) $usage->auto,
            ])->values()->all(),
            'pieces_planned' => (int) $this->pieces_planned,
            'pieces_ok' => (int) $this->pieces_ok,
            'pieces_failed' => (int) $this->pieces_planned - (int) $this->pieces_ok,
            'grams_per_piece' => (float) $this->grams_per_piece,
            'waste_grams' => (float) $this->waste_grams,
            'color_changes' => (int) $this->color_changes,
            'print_time_minutes' => (int) $this->print_time_minutes,
            'progress_percent' => (int) $this->progress_percent,
            'notes' => $this->notes,
            'result' => $result->toArray(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
