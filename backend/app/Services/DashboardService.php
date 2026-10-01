<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;

/**
 * Estatísticas do dashboard. Os valores monetários dependem dos parâmetros
 * globais, portanto são recalculados a cada consulta pelo PrintCostCalculator.
 */
class DashboardService
{
    public function __construct(
        private readonly PrintCostCalculator $calculator,
        private readonly SettingsService $settings,
    ) {}

    /**
     * Estatísticas sobre TODOS os projetos do usuário (independem dos filtros
     * aplicados à tabela).
     *
     * - items_produced: soma das quantidades;
     * - printing_minutes/hours: tempo por unidade × quantidade;
     * - retail_revenue: preço de varejo × quantidade.
     *
     * @return array{total_projects: int, items_produced: int, printing_minutes: int, printing_hours: float, retail_revenue: float}
     */
    public function statistics(User $user): array
    {
        $parameters = $this->settings->parameters();

        $projects = Project::query()
            ->whereBelongsTo($user)
            ->with('material')
            ->get();

        $printingMinutes = 0;
        $itemsProduced = 0;
        $revenueCents = 0;

        foreach ($projects as $project) {
            $quantity = (int) $project->quantity;
            $itemsProduced += $quantity;
            $printingMinutes += (int) $project->print_time_minutes * $quantity;

            $retail = $this->calculator->forProject($project, $parameters)->retail;
            // Acumula em centavos (inteiros) para não propagar erro de ponto flutuante.
            $revenueCents += (int) round($retail * 100) * $quantity;
        }

        return [
            'total_projects' => $projects->count(),
            'items_produced' => $itemsProduced,
            'printing_minutes' => $printingMinutes,
            'printing_hours' => round($printingMinutes / 60, 2),
            'retail_revenue' => $revenueCents / 100,
        ];
    }
}
