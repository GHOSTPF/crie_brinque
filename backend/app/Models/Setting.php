<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Parâmetros globais de cálculo (chave/valor numérico).
 *
 * @property int $id
 * @property string $key
 * @property string $value
 */
class Setting extends Model
{
    public const HOURLY_RATE = 'hourly_rate';

    public const FILAMENT_PRICE_KG = 'filament_price_kg';

    public const ELECTRICITY_PRICE_KWH = 'electricity_price_kwh';

    public const PRINTER_POWER_WATTS = 'printer_power_watts';

    public const MAINTENANCE_RATE = 'maintenance_rate';

    public const WHOLESALE_PROFIT_MARGIN = 'wholesale_profit_margin';

    public const RETAIL_PROFIT_MARGIN = 'retail_profit_margin';

    /**
     * Valores padrão — usados no seeder e como fallback caso alguma chave
     * ainda não exista no banco.
     *
     * @var array<string, float>
     */
    public const DEFAULTS = [
        self::HOURLY_RATE => 10.00,
        self::FILAMENT_PRICE_KG => 100.00,
        self::ELECTRICITY_PRICE_KWH => 0.95,
        self::PRINTER_POWER_WATTS => 300,
        self::MAINTENANCE_RATE => 10.00,
        self::WHOLESALE_PROFIT_MARGIN => 30.00,
        self::RETAIL_PROFIT_MARGIN => 60.00,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:4',
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::DEFAULTS);
    }
}
