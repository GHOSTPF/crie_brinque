<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PlateCapacityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Medidas da peça como fica deitada na bandeja (largura × profundidade
     * no chão, altura em Z). Peso e tempo são opcionais: com eles a resposta
     * traz a estimativa da bandeja cheia.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'width_mm' => ['required', 'numeric', 'gt:0', 'max:5000', 'decimal:0,2'],
            'depth_mm' => ['required', 'numeric', 'gt:0', 'max:5000', 'decimal:0,2'],
            'height_mm' => ['required', 'numeric', 'gt:0', 'max:5000', 'decimal:0,2'],
            'spacing_mm' => ['nullable', 'numeric', 'min:0', 'max:200', 'decimal:0,2'],
            'weight_grams' => ['nullable', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'print_time_minutes' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'material_id' => ['nullable', 'integer', Rule::exists('materials', 'id')],
        ];
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['spacing_mm', 'weight_grams', 'print_time_minutes', 'material_id'] as $field) {
            if ($this->input($field) === '') {
                $data[$field] = null;
            }
        }

        $this->merge($data);
    }

    public function spacing(): float
    {
        $spacing = $this->validated('spacing_mm');

        return $spacing === null ? 5.0 : (float) $spacing;
    }
}
