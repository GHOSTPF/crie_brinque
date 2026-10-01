<?php

namespace App\Http\Requests;

use App\Enums\ProjectStatus;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Project::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'material_id' => ['required', 'integer', Rule::exists('materials', 'id')],
            'weight_grams' => ['required', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'print_time_minutes' => ['required', 'integer', 'min:1', 'max:100000'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'wholesale_profit_margin' => ['nullable', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
            'retail_profit_margin' => ['nullable', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
        ];
    }

    /**
     * Normaliza entradas antes da validação: remove espaços e converte
     * strings vazias das margens em null (= usar margem global).
     */
    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['name', 'description'] as $field) {
            if (is_string($this->input($field))) {
                $data[$field] = trim(strip_tags($this->input($field)));
            }
        }

        foreach (['wholesale_profit_margin', 'retail_profit_margin', 'description'] as $field) {
            if (($data[$field] ?? $this->input($field)) === '') {
                $data[$field] = null;
            }
        }

        $this->merge($data);
    }
}
