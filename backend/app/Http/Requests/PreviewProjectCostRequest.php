<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Dados parciais do formulário para a prévia de custos em tempo real.
 */
class PreviewProjectCostRequest extends FormRequest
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
            'weight_grams' => ['required', 'numeric', 'min:0', 'max:100000'],
            'print_time_minutes' => ['required', 'integer', 'min:0', 'max:100000'],
            'material_id' => ['nullable', 'integer', Rule::exists('materials', 'id')],
            'wholesale_profit_margin' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'retail_profit_margin' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['material_id', 'wholesale_profit_margin', 'retail_profit_margin'] as $field) {
            if ($this->input($field) === '') {
                $data[$field] = null;
            }
        }

        $this->merge($data);
    }
}
