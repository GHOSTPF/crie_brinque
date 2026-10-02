<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Parâmetros globais usados no cálculo de custos (imutável).
 */
final readonly class CostParameters
{
    public function __construct(
        public float $hourlyRate,
        public float $filamentPriceKg,
        public float $electricityPriceKwh,
        public float $printerPowerWatts,
        public float $maintenanceRate,
        public float $wholesaleProfitMargin,
        public float $retailProfitMargin,
    ) {}

    /**
     * @param  array<string, int|float|string|null>  $values  chaves conforme Setting::DEFAULTS
     */
    public static function fromArray(array $values): self
    {
        $get = fn (string $key): float => (float) ($values[$key] ?? Setting::DEFAULTS[$key]);

        return new self(
            hourlyRate: $get(Setting::HOURLY_RATE),
            filamentPriceKg: $get(Setting::FILAMENT_PRICE_KG),
            electricityPriceKwh: $get(Setting::ELECTRICITY_PRICE_KWH),
            printerPowerWatts: $get(Setting::PRINTER_POWER_WATTS),
            maintenanceRate: $get(Setting::MAINTENANCE_RATE),
            wholesaleProfitMargin: $get(Setting::WHOLESALE_PROFIT_MARGIN),
            retailProfitMargin: $get(Setting::RETAIL_PROFIT_MARGIN),
        );
    }

    public static function defaults(): self
    {
        return self::fromArray(Setting::DEFAULTS);
    }

    /**
     * Consumo e valor da hora da impressora; campos nulos mantêm o global.
     */
    public function withPrinter(?float $powerWatts, ?float $hourlyRate): self
    {
        return new self(
            hourlyRate: $hourlyRate ?? $this->hourlyRate,
            filamentPriceKg: $this->filamentPriceKg,
            electricityPriceKwh: $this->electricityPriceKwh,
            printerPowerWatts: $powerWatts ?? $this->printerPowerWatts,
            maintenanceRate: $this->maintenanceRate,
            wholesaleProfitMargin: $this->wholesaleProfitMargin,
            retailProfitMargin: $this->retailProfitMargin,
        );
    }

    /**
     * @return array<string, float>
     */
    public function toArray(): array
    {
        return [
            Setting::HOURLY_RATE => $this->hourlyRate,
            Setting::FILAMENT_PRICE_KG => $this->filamentPriceKg,
            Setting::ELECTRICITY_PRICE_KWH => $this->electricityPriceKwh,
            Setting::PRINTER_POWER_WATTS => $this->printerPowerWatts,
            Setting::MAINTENANCE_RATE => $this->maintenanceRate,
            Setting::WHOLESALE_PROFIT_MARGIN => $this->wholesaleProfitMargin,
            Setting::RETAIL_PROFIT_MARGIN => $this->retailProfitMargin,
        ];
    }
}
