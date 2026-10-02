<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPrinterConnection;
use App\Models\Printer;
use App\Support\PrinterModels;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePrinterRequest extends FormRequest
{
    use ValidatesPrinterConnection;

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
            'model' => ['required', 'string', Rule::in(PrinterModels::keys())],
            'brand' => ['nullable', 'string', 'max:60'],
            'bed_width_mm' => ['required', 'numeric', 'gt:0', 'max:5000', 'decimal:0,2'],
            'bed_depth_mm' => ['required', 'numeric', 'gt:0', 'max:5000', 'decimal:0,2'],
            'max_height_mm' => ['required', 'numeric', 'gt:0', 'max:5000', 'decimal:0,2'],
            'edge_margin_mm' => ['nullable', 'numeric', 'min:0', 'max:500', 'decimal:0,2'],
            'power_watts' => ['nullable', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'color_slots' => ['nullable', 'integer', 'min:1', 'max:32'],
            'purge_grams_per_change' => ['nullable', 'numeric', 'min:0', 'max:1000', 'decimal:0,2'],
            'active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            ...$this->connectionRules($this->storedPrinter()?->access_code !== null),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->connectionMessages();
    }

    /**
     * Impressora em edição (nula no cadastro).
     */
    protected function storedPrinter(): ?Printer
    {
        $printer = $this->route('printer');

        return $printer instanceof Printer ? $printer : null;
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['name', 'brand', 'notes'] as $field) {
            if (is_string($this->input($field))) {
                $data[$field] = trim(strip_tags($this->input($field)));
            }
        }

        foreach (['brand', 'edge_margin_mm', 'power_watts', 'hourly_rate', 'color_slots', 'purge_grams_per_change', 'notes'] as $field) {
            if (($data[$field] ?? $this->input($field)) === '') {
                $data[$field] = null;
            }
        }

        if ($this->input('model') === null || $this->input('model') === '') {
            $data['model'] = PrinterModels::CUSTOM;
        }

        $this->merge($data);
        $this->prepareConnection();
    }

    /**
     * Campos opcionais vazios recebem o padrão (margem 5 mm, 1 cor, sem purga).
     *
     * @return array<string, mixed>
     */
    public function printerData(): array
    {
        $data = $this->validated();
        $data['edge_margin_mm'] ??= 5;
        $data['color_slots'] ??= 1;
        $data['purge_grams_per_change'] ??= 0;

        // Código vazio na edição mantém o que já está salvo (ele nunca volta para a tela).
        if (($data['access_code'] ?? null) === null && $this->storedPrinter() !== null) {
            unset($data['access_code']);
        }

        return $data;
    }
}
