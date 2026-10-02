<?php

namespace App\Http\Requests;

use App\Enums\OrderStatus;
use App\Enums\PriceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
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
            'customer_name' => ['required', 'string', 'min:2', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:150'],
            'price_type' => ['required', Rule::enum(PriceType::class)],
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:9999999.99', 'decimal:0,2'],
            'shipping' => ['nullable', 'numeric', 'min:0', 'max:9999999.99', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            // Vazio → preço do produto conforme a tabela (varejo/atacado).
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99', 'decimal:0,2'],
            'items.*.notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'items' => 'itens',
            'items.*.product_id' => 'produto',
            'items.*.quantity' => 'quantidade',
            'items.*.unit_price' => 'preço unitário',
            'items.*.notes' => 'observação do item',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Adicione pelo menos um produto ao pedido.',
            'items.min' => 'Adicione pelo menos um produto ao pedido.',
            'items.*.product_id.distinct' => 'Este produto já está no pedido; altere a quantidade.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['customer_name', 'customer_phone', 'customer_email', 'notes'] as $field) {
            if (is_string($this->input($field))) {
                $data[$field] = trim(strip_tags($this->input($field)));
            }
        }

        foreach (['customer_phone', 'customer_email', 'notes', 'due_date', 'discount', 'shipping'] as $field) {
            if (($data[$field] ?? $this->input($field)) === '') {
                $data[$field] = null;
            }
        }

        if (is_array($this->input('items'))) {
            $data['items'] = array_map(function ($item) {
                if (! is_array($item)) {
                    return $item;
                }
                if (is_string($item['notes'] ?? null)) {
                    $item['notes'] = trim(strip_tags($item['notes'])) ?: null;
                }
                if (($item['unit_price'] ?? null) === '') {
                    $item['unit_price'] = null;
                }

                return $item;
            }, $this->input('items'));
        }

        $this->merge($data);
    }

    /**
     * Desconto e frete vazios viram 0.
     *
     * @return array<string, mixed>
     */
    public function orderData(): array
    {
        $data = $this->validated();
        $data['discount'] ??= 0;
        $data['shipping'] ??= 0;

        return $data;
    }
}
