<?php

namespace App\Http\Resources;

use App\Models\Project;
use App\Services\PrintCostCalculator;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Projeto + custos calculados no backend (fonte oficial).
 * Os custos são sempre recalculados a partir dos parâmetros atuais.
 *
 * @mixin Project
 */
class ProjectResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Project $project */
        $project = $this->resource;

        $breakdown = app(PrintCostCalculator::class)
            ->forProject($project, app(SettingsService::class)->parameters());

        return [
            'id' => $project->id,
            'name' => $project->name,
            'description' => $project->description,
            'material_id' => $project->material_id,
            'material' => $this->whenLoaded('material', fn () => [
                'id' => $project->material->id,
                'name' => $project->material->name,
                'color' => $project->material->color,
            ]),
            'weight_grams' => (float) $project->weight_grams,
            'print_time_minutes' => (int) $project->print_time_minutes,
            'quantity' => (int) $project->quantity,
            'status' => $project->status->value,
            'status_label' => $project->status->label(),
            'wholesale_profit_margin' => $project->wholesale_profit_margin !== null ? (float) $project->wholesale_profit_margin : null,
            'retail_profit_margin' => $project->retail_profit_margin !== null ? (float) $project->retail_profit_margin : null,
            'costs' => $breakdown->toArray(),
            'applied_parameters' => $breakdown->appliedParameters(),
            'created_at' => $project->created_at?->toIso8601String(),
            'updated_at' => $project->updated_at?->toIso8601String(),
        ];
    }
}
