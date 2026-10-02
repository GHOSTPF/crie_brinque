<?php

namespace App\Services;

use App\Models\Filament;
use App\Models\FilamentMovement;
use App\Models\PrintJob;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Baixas e estornos do estoque de filamento, em gramas.
 *
 * Consumo: sai primeiro do rolo aberto; quando ele acaba, abre um rolo
 * fechado (quantity − 1, rolo aberto + peso do rolo). Estorno: volta para
 * o rolo aberto e, se completar um rolo, vira rolo fechado de novo.
 *
 * As contas são feitas em centésimos de grama (inteiros) para não acumular
 * erro de ponto flutuante. Toda variação gera um FilamentMovement.
 */
class FilamentStockService
{
    /**
     * Soma (+) ou consome (−) gramas. Deve rodar dentro de uma transação.
     *
     * @param  string  $errorKey  campo do erro de validação quando falta filamento
     *
     * @throws ValidationException quando o consumo é maior que o estoque.
     */
    public function change(
        Filament $filament,
        float $grams,
        string $reason,
        ?User $user = null,
        ?PrintJob $job = null,
        string $errorKey = 'grams',
    ): FilamentMovement {
        /** @var Filament $locked */
        $locked = Filament::query()->whereKey($filament->id)->lockForUpdate()->firstOrFail();

        $spool = self::cents($locked->spool_weight_grams);
        $spools = $locked->quantity;
        $open = self::cents($locked->open_spool_grams) + self::cents($grams);

        if ($grams < 0) {
            while ($open < 0 && $spools > 0) {
                $spools--;
                $open += $spool;
            }

            if ($open < 0) {
                throw ValidationException::withMessages([
                    $errorKey => sprintf(
                        'Filamento insuficiente em "%s %s": disponível %s g, necessário %s g.',
                        $locked->name,
                        $locked->color_name,
                        self::format($locked->totalGrams()),
                        self::format(abs($grams)),
                    ),
                ]);
            }
        } else {
            // Rolo aberto que volta a ficar cheio vira rolo fechado de novo.
            while ($spool > 0 && $open >= $spool) {
                $spools++;
                $open -= $spool;
            }
        }

        $locked->quantity = $spools;
        $locked->open_spool_grams = $open / 100;
        $locked->save();

        $filament->setRawAttributes($locked->getAttributes(), true);

        return $this->record($locked, $grams, $reason, $user, $job);
    }

    /**
     * Registra uma variação já aplicada (ajuste manual de rolos, edição do cadastro).
     */
    public function record(Filament $filament, float $grams, string $reason, ?User $user = null, ?PrintJob $job = null): FilamentMovement
    {
        return FilamentMovement::query()->create([
            'filament_id' => $filament->id,
            'print_job_id' => $job?->id,
            'user_id' => $user?->id,
            'grams' => round($grams, 2),
            'balance_after_grams' => $filament->totalGrams(),
            'reason' => mb_substr($reason, 0, 150),
        ]);
    }

    /**
     * Ajuste manual de rolos fechados (+/−), com registro no histórico.
     *
     * @throws ValidationException quando ficaria negativo.
     */
    public function adjustSpools(Filament $filament, int $spools, ?User $user = null): Filament
    {
        return DB::transaction(function () use ($filament, $spools, $user) {
            /** @var Filament $locked */
            $locked = Filament::query()->whereKey($filament->id)->lockForUpdate()->firstOrFail();

            if ($locked->quantity + $spools < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Estoque insuficiente: há {$locked->quantity} rolo(s) de {$locked->name}.",
                ]);
            }

            $locked->quantity += $spools;
            $locked->save();

            $grams = $spools * (float) $locked->spool_weight_grams;
            $this->record($locked, $grams, $spools > 0 ? "Entrada de {$spools} rolo(s)" : 'Saída de '.abs($spools).' rolo(s)', $user);

            return $locked;
        });
    }

    private static function cents(mixed $grams): int
    {
        return (int) round((float) $grams * 100);
    }

    private static function format(float $grams): string
    {
        return number_format($grams, 2, ',', '.');
    }
}
