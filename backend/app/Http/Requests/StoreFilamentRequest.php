<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFilamentRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'brand' => ['nullable', 'string', 'max:60'],
            'material_id' => ['nullable', 'integer', Rule::exists('materials', 'id')],
            'color_name' => ['required', 'string', 'min:1', 'max:40'],
            'color_hex' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'diameter_mm' => ['required', 'numeric', 'min:0.5', 'max:5', 'decimal:0,2'],
            'spool_weight_grams' => ['required', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'open_spool_grams' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'min_quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'price_per_spool' => ['nullable', 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'],
            'location' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['name', 'brand', 'color_name', 'location', 'notes'] as $field) {
            if (is_string($this->input($field))) {
                $data[$field] = trim(strip_tags($this->input($field)));
            }
        }

        foreach (['brand', 'material_id', 'color_hex', 'open_spool_grams', 'min_quantity', 'price_per_spool', 'location', 'notes'] as $field) {
            if (($data[$field] ?? $this->input($field)) === '') {
                $data[$field] = null;
            }
        }

        $this->merge($data);
    }

    /**
     * Campos numéricos opcionais vazios viram 0.
     *
     * @return array<string, mixed>
     */
    public function filamentData(): array
    {
        $data = $this->validated();
        $data['open_spool_grams'] ??= 0;
        $data['min_quantity'] ??= 0;

        return $data;
    }
}
