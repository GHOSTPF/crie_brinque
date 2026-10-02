<?php

namespace App\Http\Resources;

use App\Models\Printer;
use App\Support\PrinterModels;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Printer
 */
class PrinterResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'model' => $this->model,
            'model_label' => PrinterModels::label($this->model),
            'brand' => $this->brand,
            'bed_width_mm' => (float) $this->bed_width_mm,
            'bed_depth_mm' => (float) $this->bed_depth_mm,
            'max_height_mm' => (float) $this->max_height_mm,
            'edge_margin_mm' => (float) $this->edge_margin_mm,
            'power_watts' => $this->power_watts !== null ? (float) $this->power_watts : null,
            'hourly_rate' => $this->hourly_rate !== null ? (float) $this->hourly_rate : null,
            'color_slots' => (int) $this->color_slots,
            'purge_grams_per_change' => (float) $this->purge_grams_per_change,
            'active' => (bool) $this->active,
            'notes' => $this->notes,
            'print_jobs_count' => $this->whenCounted('printJobs'),
            // O access code nunca é devolvido; só se existe.
            'connection' => [
                'type' => $this->connection_type->value,
                'label' => $this->connection_type->label(),
                'host' => $this->host,
                'port' => $this->port,
                'effective_port' => $this->port ?? $this->connection_type->defaultPort(),
                'serial_number' => $this->serial_number,
                'has_access_code' => $this->access_code !== null,
                'last_status' => $this->last_status,
                'last_seen_at' => $this->last_seen_at?->toIso8601String(),
                'last_error' => $this->last_error,
            ],
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
