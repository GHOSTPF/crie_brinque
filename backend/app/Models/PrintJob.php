<?php

namespace App\Models;

use Database\Factories\PrintJobFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Uma bandeja impressa. O status é derivado das peças boas:
 * todas boas → success; algumas → partial; nenhuma → failed.
 *
 * @property int $id
 * @property int $printer_id
 * @property int|null $product_id
 * @property int|null $material_id
 * @property string $name
 * @property Carbon $printed_at
 * @property int $pieces_planned
 * @property int $pieces_ok
 * @property string $grams_per_piece
 * @property string $waste_grams
 * @property int $color_changes
 * @property int $print_time_minutes
 * @property int $progress_percent
 * @property string|null $notes
 * @property-read Printer $printer
 * @property-read Product|null $product
 * @property-read Material|null $material
 */
class PrintJob extends Model
{
    /** @use HasFactory<PrintJobFactory> */
    use HasFactory;

    public const SUCCESS = 'success';

    public const PARTIAL = 'partial';

    public const FAILED = 'failed';

    /**
     * Relações usadas pelo PrintJobResource (evita lazy loading).
     *
     * @var list<string>
     */
    public const RELATIONS = ['printer', 'product', 'material', 'filamentUsages.filament'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'printer_id',
        'product_id',
        'material_id',
        'name',
        'printed_at',
        'pieces_planned',
        'pieces_ok',
        'grams_per_piece',
        'waste_grams',
        'color_changes',
        'print_time_minutes',
        'progress_percent',
        'notes',
    ];

    protected $attributes = [
        'waste_grams' => 0,
        'color_changes' => 0,
        'progress_percent' => 100,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'printed_at' => 'date',
            'pieces_planned' => 'integer',
            'pieces_ok' => 'integer',
            'grams_per_piece' => 'decimal:2',
            'waste_grams' => 'decimal:2',
            'color_changes' => 'integer',
            'print_time_minutes' => 'integer',
            'progress_percent' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Printer, $this>
     */
    public function printer(): BelongsTo
    {
        return $this->belongsTo(Printer::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    /**
     * @return HasMany<PrintJobFilament, $this>
     */
    public function filamentUsages(): HasMany
    {
        return $this->hasMany(PrintJobFilament::class)->orderBy('id');
    }

    public function status(): string
    {
        return match (true) {
            $this->pieces_ok >= $this->pieces_planned => self::SUCCESS,
            $this->pieces_ok > 0 => self::PARTIAL,
            default => self::FAILED,
        };
    }

    /**
     * @param  Builder<PrintJob>  $query
     */
    public function scopeOfStatus(Builder $query, ?string $status): void
    {
        match ($status) {
            self::SUCCESS => $query->whereColumn('pieces_ok', '>=', 'pieces_planned'),
            self::PARTIAL => $query->where('pieces_ok', '>', 0)->whereColumn('pieces_ok', '<', 'pieces_planned'),
            self::FAILED => $query->where('pieces_ok', 0),
            default => null,
        };
    }

    /**
     * Busca pelo nome da bandeja (case-insensitive no PostgreSQL).
     *
     * @param  Builder<PrintJob>  $query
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
}
