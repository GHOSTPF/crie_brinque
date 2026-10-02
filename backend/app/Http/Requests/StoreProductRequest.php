<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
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
        $product = $this->route('product');

        return [
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'sku' => [
                'nullable', 'string', 'max:40',
                Rule::unique('products', 'sku')->ignore($product instanceof Product ? $product->id : null),
            ],
            'category' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'material_id' => ['nullable', 'integer', Rule::exists('materials', 'id')],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'width_mm' => ['nullable', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'height_mm' => ['nullable', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'depth_mm' => ['nullable', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'weight_grams' => ['required', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'print_time_minutes' => ['required', 'integer', 'min:1', 'max:100000'],
            'parts_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'infill_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'layer_height_mm' => ['nullable', 'numeric', 'min:0.01', 'max:2', 'decimal:0,2'],
            'age_range' => ['nullable', 'string', 'max:30'],
            'wholesale_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99', 'decimal:0,2'],
            'retail_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99', 'decimal:0,2'],
            'min_stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['name', 'sku', 'category', 'description', 'age_range'] as $field) {
            if (is_string($this->input($field))) {
                $data[$field] = trim(strip_tags($this->input($field)));
            }
        }

        foreach ([
            'sku', 'category', 'description', 'age_range', 'material_id', 'color',
            'width_mm', 'height_mm', 'depth_mm', 'infill_percent', 'layer_height_mm',
            'wholesale_price', 'retail_price', 'min_stock',
        ] as $field) {
            if (($data[$field] ?? $this->input($field)) === '') {
                $data[$field] = null;
            }
        }

        $this->merge($data);
    }

    /**
     * min_stock nulo vira 0 (sem alerta).
     *
     * @return array<string, mixed>
     */
    public function productData(): array
    {
        $data = $this->validated();
        $data['min_stock'] ??= 0;

        return $data;
    }
}
