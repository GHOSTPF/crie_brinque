<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Filamento gasto em uma bandeja e as gramas baixadas do estoque.
 *
 * @property int $id
 * @property int $print_job_id
 * @property int|null $filament_id
 * @property string $grams
 * @property bool $auto
 * @property-read Filament|null $filament
 */
class PrintJobFilament extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'print_job_id',
        'filament_id',
        'grams',
        'auto',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grams' => 'decimal:2',
            'auto' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Filament, $this>
     */
    public function filament(): BelongsTo
    {
        return $this->belongsTo(Filament::class);
    }
}
