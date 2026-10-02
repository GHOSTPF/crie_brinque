<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Entrada (+) ou saída (−) manual no estoque de brinquedos.
 */
class AdjustStockRequest extends FormRequest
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
            'quantity' => ['required', 'integer', 'not_in:0', 'min:-1000000', 'max:1000000'],
            'reason' => ['nullable', 'string', 'max:150'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $this->merge(['reason' => trim(strip_tags($this->input('reason')))]);
        }
    }

    public function reason(): string
    {
        $reason = $this->validated('reason');

        if (is_string($reason) && $reason !== '') {
            return $reason;
        }

        return (int) $this->validated('quantity') > 0 ? 'Entrada manual' : 'Saída manual';
    }
}
