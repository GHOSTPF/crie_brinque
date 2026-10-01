<?php

namespace App\Services;

use App\Models\Material;
use App\Models\Project;
use App\Models\User;
use App\Support\CostBreakdown;
use App\Support\CostInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Casos de uso de projetos: consulta filtrada, persistência e prévia de custos.
 */
class ProjectService
{
    public function __construct(
        private readonly PrintCostCalculator $calculator,
        private readonly SettingsService $settings,
    ) {}

    /**
     * @param  array{search?: ?string, material?: int|string|null, status?: ?string}  $filters
     * @return Builder<Project>
     */
    public function query(User $user, array $filters = []): Builder
    {
        return Project::query()
            ->whereBelongsTo($user)
            ->with('material')
            ->search($filters['search'] ?? null)
            ->ofMaterial($filters['material'] ?? null)
            ->ofStatus($filters['status'] ?? null)
            ->orderedByStatus();
    }

    /**
     * @param  array{search?: ?string, material?: int|string|null, status?: ?string}  $filters
     * @return Collection<int, Project>
     */
    public function list(User $user, array $filters = []): Collection
    {
        return $this->query($user, $filters)->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): Project
    {
        /** @var Project $project */
        $project = $user->projects()->create($data);

        return $project->load('material');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Project $project, array $data): Project
    {
        $project->update($data);

        return $project->refresh()->load('material');
    }

    public function delete(Project $project): void
    {
        $project->delete();
    }

    /**
     * Prévia de custos para dados ainda não salvos (modal de criação/edição).
     *
     * @param  array{weight_grams: float|int|string, print_time_minutes: int|string, material_id?: int|string|null, wholesale_profit_margin?: float|int|string|null, retail_profit_margin?: float|int|string|null}  $data
     */
    public function preview(array $data): CostBreakdown
    {
        $materialPrice = null;

        if (! empty($data['material_id'])) {
            $price = Material::query()->whereKey($data['material_id'])->value('price_per_kg');
            $materialPrice = $price !== null ? (float) $price : null;
        }

        $input = new CostInput(
            weightGrams: (float) $data['weight_grams'],
            printTimeMinutes: (int) $data['print_time_minutes'],
            materialPricePerKg: $materialPrice,
            wholesaleProfitMargin: self::nullableFloat($data['wholesale_profit_margin'] ?? null),
            retailProfitMargin: self::nullableFloat($data['retail_profit_margin'] ?? null),
        );

        return $this->calculator->calculate($input, $this->settings->parameters());
    }

    private static function nullableFloat(mixed $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }
}
