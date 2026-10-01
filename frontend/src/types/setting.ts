export interface Setting {
  hourly_rate: number
  filament_price_kg: number
  electricity_price_kwh: number
  printer_power_watts: number
  maintenance_rate: number
  wholesale_profit_margin: number
  retail_profit_margin: number
}

export type SettingKey = keyof Setting
