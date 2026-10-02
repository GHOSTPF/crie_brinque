<?php

namespace App\Models;

use Database\Factories\FilamentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Item do estoque de filamentos (rolos de uma mesma marca/cor/diâmetro).
 *
 * @property int $id
 * @property string $name
 * @property string|null $brand
 * @property int|null $material_id
 * @property string $color_name
 * @property string|null $color_hex
 * @property string $diameter_mm
 * @property string $spool_weight_grams
 * @property int $quantity
 * @property string $open_spool_grams
 * @property int $min_quantity
 * @property string|null $price_per_spool
 * @property string|null $location
 * @property string|null $notes
 * @property-read Material|null $material
 */
class Filament extends Model
{
    /** @use HasFactory<FilamentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'brand',
        'material_id',
        'color_name',
        'color_hex',
        'diameter_mm',
        'spool_weight_grams',
        'quantity',
        'open_spool_grams',
        'min_quantity',
        'price_per_spool',
        'location',
        'notes',
    ];

    protected $attributes = [
        'diameter_mm' => 1.75,
        'spool_weight_grams' => 1000,
        'quantity' => 0,
        'open_spool_grams' => 0,
        'min_quantity' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'diameter_mm' => 'decimal:2',
            'spool_weight_grams' => 'decimal:2',
            'quantity' => 'integer',
            'open_spool_grams' => 'decimal:2',
            'min_quantity' => 'integer',
            'price_per_spool' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /**
     * @return HasMany<FilamentMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(FilamentMovement::class);
    }

    /**
     * Peso total disponível: rolos fechados + restante do rolo aberto.
     */
    public function totalGrams(): float
    {
        return round($this->quantity * (float) $this->spool_weight_grams + (float) $this->open_spool_grams, 2);
    }

    public function isLowStock(): bool
    {
        return $this->quantity <= $this->min_quantity;
    }

    /**
     * Busca por nome, marca ou cor (case-insensitive no PostgreSQL).
     *
     * @param  Builder<Filament>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        $query->where(fn (Builder $q) => $q
            ->where('name', 'ilike', $like)
            ->orWhere('brand', 'ilike', $like)
            ->orWhere('color_name', 'ilike', $like));
    }
}
