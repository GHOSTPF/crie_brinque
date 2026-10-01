<?php

namespace App\Http\Requests;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            Setting::HOURLY_RATE => ['required', 'numeric', 'min:0', 'max:100000', 'decimal:0,4'],
            Setting::FILAMENT_PRICE_KG => ['required', 'numeric', 'min:0', 'max:100000', 'decimal:0,4'],
            Setting::ELECTRICITY_PRICE_KWH => ['required', 'numeric', 'min:0', 'max:1000', 'decimal:0,4'],
            Setting::PRINTER_POWER_WATTS => ['required', 'numeric', 'min:1', 'max:100000', 'decimal:0,4'],
            Setting::MAINTENANCE_RATE => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,4'],
            Setting::WHOLESALE_PROFIT_MARGIN => ['required', 'numeric', 'min:0', 'max:1000', 'decimal:0,4'],
            Setting::RETAIL_PROFIT_MARGIN => ['required', 'numeric', 'min:0', 'max:1000', 'decimal:0,4'],
        ];
    }
}
