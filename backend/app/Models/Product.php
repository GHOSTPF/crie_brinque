<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Produto do catálogo (brinquedo) com especificações, preços e estoque.
 *
 * @property int $id
 * @property string $name
 * @property string|null $sku
 * @property string|null $category
 * @property string|null $description
 * @property string|null $photo_path
 * @property int|null $material_id
 * @property string|null $color
 * @property string|null $width_mm
 * @property string|null $height_mm
 * @property string|null $depth_mm
 * @property string $weight_grams
 * @property int $print_time_minutes
 * @property int $parts_count
 * @property int|null $infill_percent
 * @property string|null $layer_height_mm
 * @property string|null $age_range
 * @property string|null $wholesale_price
 * @property string|null $retail_price
 * @property int $stock_quantity
 * @property int $min_stock
 * @property bool $active
 * @property-read Material|null $material
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * photo_path e stock_quantity não são preenchíveis: a foto tem endpoint
     * próprio e o estoque só muda por movimentações registradas.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'sku',
        'category',
        'description',
        'material_id',
        'color',
        'width_mm',
        'height_mm',
        'depth_mm',
        'weight_grams',
        'print_time_minutes',
        'parts_count',
        'infill_percent',
        'layer_height_mm',
        'age_range',
        'wholesale_price',
        'retail_price',
        'min_stock',
        'active',
    ];

    protected $attributes = [
        'active' => true,
        'parts_count' => 1,
        'stock_quantity' => 0,
        'min_stock' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width_mm' => 'decimal:2',
            'height_mm' => 'decimal:2',
            'depth_mm' => 'decimal:2',
            'weight_grams' => 'decimal:2',
            'print_time_minutes' => 'integer',
            'parts_count' => 'integer',
            'infill_percent' => 'integer',
            'layer_height_mm' => 'decimal:2',
            'wholesale_price' => 'decimal:2',
            'retail_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'min_stock' => 'integer',
            'active' => 'boolean',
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
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->min_stock;
    }

    /**
     * Busca por nome, código ou categoria (case-insensitive no PostgreSQL).
     *
     * @param  Builder<Product>  $query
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
            ->orWhere('sku', 'ilike', $like)
            ->orWhere('category', 'ilike', $like));
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }

    /**
     * @param  Builder<Product>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->whereColumn('stock_quantity', '<=', 'min_stock');
    }
}
