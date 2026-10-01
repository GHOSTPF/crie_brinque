<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $material_id
 * @property string $name
 * @property string|null $description
 * @property string $weight_grams
 * @property int $print_time_minutes
 * @property int $quantity
 * @property ProjectStatus $status
 * @property string|null $wholesale_profit_margin
 * @property string|null $retail_profit_margin
 * @property-read Material $material
 * @property-read User $user
 */
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    /**
     * user_id não é preenchível: o dono é sempre o usuário autenticado.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'material_id',
        'weight_grams',
        'print_time_minutes',
        'quantity',
        'status',
        'wholesale_profit_margin',
        'retail_profit_margin',
    ];

    protected $attributes = [
        'status' => 'pending',
        'quantity' => 1,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight_grams' => 'decimal:2',
            'print_time_minutes' => 'integer',
            'quantity' => 'integer',
            'status' => ProjectStatus::class,
            'wholesale_profit_margin' => 'decimal:2',
            'retail_profit_margin' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /**
     * Busca por nome (case-insensitive no PostgreSQL).
     *
     * @param  Builder<Project>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term);

        $query->where('name', 'ilike', '%'.$escaped.'%');
    }

    /**
     * @param  Builder<Project>  $query
     */
    public function scopeOfMaterial(Builder $query, int|string|null $materialId): void
    {
        if ($materialId !== null && $materialId !== '') {
            $query->where('material_id', (int) $materialId);
        }
    }

    /**
     * Filtro de status. Aceita um status específico ou os grupos
     * "active" (pendente + em andamento) e "completed".
     *
     * Na aba "Ativos" os projetos em andamento aparecem antes dos pendentes.
     *
     * @param  Builder<Project>  $query
     */
    public function scopeOfStatus(Builder $query, ?string $status): void
    {
        match ($status) {
            null, '', 'all' => null,
            'active' => $query->whereIn('status', array_map(
                fn (ProjectStatus $s) => $s->value,
                ProjectStatus::active()
            )),
            default => $query->where('status', $status),
        };
    }

    /**
     * Ordenação padrão: em andamento → pendente → concluído, mais recentes primeiro.
     *
     * @param  Builder<Project>  $query
     */
    public function scopeOrderedByStatus(Builder $query): void
    {
        $query->orderByRaw(
            'CASE status WHEN ? THEN 0 WHEN ? THEN 1 ELSE 2 END',
            [ProjectStatus::Printing->value, ProjectStatus::Pending->value]
        )->orderByDesc('updated_at')->orderByDesc('id');
    }
}
