<?php

namespace App\Models;

use App\Enums\PrinterConnectionType;
use App\Printers\PrinterConnection;
use Database\Factories\PrinterFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Impressora 3D com a área útil da bandeja e os dados usados nos custos.
 *
 * @property int $id
 * @property string $name
 * @property string $model
 * @property string|null $brand
 * @property string $bed_width_mm
 * @property string $bed_depth_mm
 * @property string $max_height_mm
 * @property string $edge_margin_mm
 * @property string|null $power_watts
 * @property string|null $hourly_rate
 * @property int $color_slots
 * @property string $purge_grams_per_change
 * @property bool $active
 * @property string|null $notes
 * @property PrinterConnectionType $connection_type
 * @property string|null $host
 * @property int|null $port
 * @property string|null $serial_number
 * @property string|null $access_code
 * @property array<string, mixed>|null $last_status
 * @property \Illuminate\Support\Carbon|null $last_seen_at
 * @property string|null $last_error
 */
class Printer extends Model
{
    /** @use HasFactory<PrinterFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'model',
        'brand',
        'bed_width_mm',
        'bed_depth_mm',
        'max_height_mm',
        'edge_margin_mm',
        'power_watts',
        'hourly_rate',
        'color_slots',
        'purge_grams_per_change',
        'active',
        'notes',
        'connection_type',
        'host',
        'port',
        'serial_number',
        'access_code',
    ];

    /**
     * O access code nunca sai pela API (PrinterResource expõe só has_access_code).
     *
     * @var list<string>
     */
    protected $hidden = [
        'access_code',
    ];

    protected $attributes = [
        'connection_type' => 'manual',
        'model' => 'custom',
        'edge_margin_mm' => 5,
        'color_slots' => 1,
        'purge_grams_per_change' => 0,
        'active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bed_width_mm' => 'decimal:2',
            'bed_depth_mm' => 'decimal:2',
            'max_height_mm' => 'decimal:2',
            'edge_margin_mm' => 'decimal:2',
            'power_watts' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'color_slots' => 'integer',
            'purge_grams_per_change' => 'decimal:2',
            'active' => 'boolean',
            'connection_type' => PrinterConnectionType::class,
            'port' => 'integer',
            'access_code' => 'encrypted',
            'last_status' => 'array',
            'last_seen_at' => 'datetime',
        ];
    }

    public function connection(): PrinterConnection
    {
        return new PrinterConnection(
            type: $this->connection_type,
            host: $this->host,
            port: $this->port,
            serialNumber: $this->serial_number,
            accessCode: $this->access_code,
        );
    }

    /**
     * @return HasMany<PrintJob, $this>
     */
    public function printJobs(): HasMany
    {
        return $this->hasMany(PrintJob::class);
    }

    /**
     * @param  Builder<Printer>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('active', true);
    }
}
