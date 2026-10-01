<?php

namespace App\Http\Requests;

use App\Models\Material;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMaterialRequest extends FormRequest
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
        $material = $this->route('material');

        return [
            'name' => [
                'required', 'string', 'min:2', 'max:60',
                Rule::unique('materials', 'name')->ignore($material instanceof Material ? $material->id : null),
            ],
            'price_per_kg' => ['nullable', 'numeric', 'min:0', 'max:999999.99', 'decimal:0,2'],
            'density' => ['nullable', 'numeric', 'min:0.1', 'max:30', 'decimal:0,3'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        if (is_string($this->input('name'))) {
            $data['name'] = trim(strip_tags($this->input('name')));
        }

        foreach (['price_per_kg', 'density', 'color'] as $field) {
            if ($this->input($field) === '') {
                $data[$field] = null;
            }
        }

        $this->merge($data);
    }
}
