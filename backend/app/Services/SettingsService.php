<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\CostParameters;
use Illuminate\Support\Facades\DB;

/**
 * Leitura e atualização dos parâmetros globais de cálculo.
 * Registrado como "scoped" (uma instância por requisição) — ver AppServiceProvider.
 */
class SettingsService
{
    private ?CostParameters $cached = null;

    public function parameters(): CostParameters
    {
        if ($this->cached !== null) {
            return $this->cached;
        }

        /** @var array<string, string> $stored */
        $stored = Setting::query()
            ->whereIn('key', Setting::keys())
            ->pluck('value', 'key')
            ->all();

        return $this->cached = CostParameters::fromArray($stored);
    }

    /**
     * @param  array<string, int|float|string>  $values
     */
    public function update(array $values): CostParameters
    {
        $now = now();

        $rows = collect($values)
            ->only(Setting::keys())
            ->map(fn ($value, string $key) => [
                'key' => $key,
                'value' => $value,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values()
            ->all();

        DB::transaction(function () use ($rows) {
            Setting::query()->upsert($rows, ['key'], ['value', 'updated_at']);
        });

        $this->cached = null;

        return $this->parameters();
    }
}
