<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Movimentação do estoque de filamento, em gramas.
 *
 * @property int $id
 * @property int $filament_id
 * @property int|null $print_job_id
 * @property int|null $user_id
 * @property string $grams
 * @property string $balance_after_grams
 * @property string $reason
 * @property-read Filament $filament
 * @property-read PrintJob|null $printJob
 * @property-read User|null $user
 */
class FilamentMovement extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'filament_id',
        'print_job_id',
        'user_id',
        'grams',
        'balance_after_grams',
        'reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grams' => 'decimal:2',
            'balance_after_grams' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Filament, $this>
     */
    public function filament(): BelongsTo
    {
        return $this->belongsTo(Filament::class);
    }

    /**
     * @return BelongsTo<PrintJob, $this>
     */
    public function printJob(): BelongsTo
    {
        return $this->belongsTo(PrintJob::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
