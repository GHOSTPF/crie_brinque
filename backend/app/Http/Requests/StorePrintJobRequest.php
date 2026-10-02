<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePrintJobRequest extends FormRequest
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
            'printer_id' => ['required', 'integer', Rule::exists('printers', 'id')],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'material_id' => ['nullable', 'integer', Rule::exists('materials', 'id')],
            'name' => ['nullable', 'required_without:product_id', 'string', 'min:2', 'max:150'],
            'printed_at' => ['required', 'date_format:Y-m-d'],
            'pieces_planned' => ['required', 'integer', 'min:1', 'max:100000'],
            'pieces_ok' => ['required', 'integer', 'min:0', 'lte:pieces_planned'],
            'grams_per_piece' => ['required', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
            'waste_grams' => ['nullable', 'numeric', 'min:0', 'max:100000', 'decimal:0,2'],
            'color_changes' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'print_time_minutes' => ['required', 'integer', 'min:1', 'max:100000'],
            'progress_percent' => ['nullable', 'integer', 'min:1', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            // Filamentos para dar baixa. Sem gramas = recebe o restante do total da bandeja.
            'filaments' => ['sometimes', 'array', 'max:16'],
            'filaments.*.filament_id' => ['required', 'integer', 'distinct', Rule::exists('filaments', 'id')],
            'filaments.*.grams' => ['nullable', 'numeric', 'gt:0', 'max:100000', 'decimal:0,2'],
        ];
    }

    /**
     * @return list<\Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $auto = collect((array) $this->input('filaments', []))
                    ->filter(fn ($usage) => is_array($usage) && ($usage['grams'] ?? null) === null);

                if ($auto->count() > 1) {
                    $validator->errors()->add('filaments', 'Só um filamento pode ficar sem gramas (ele recebe o restante do total).');
                }
            },
        ];
    }

    /**
     * Filamentos informados, ou null quando o campo não veio (na edição,
     * mantém os filamentos atuais).
     *
     * @return list<array{filament_id: int, grams: float|null}>|null
     */
    public function filamentUsages(): ?array
    {
        if (! $this->has('filaments')) {
            return null;
        }

        return array_map(fn (array $usage) => [
            'filament_id' => (int) $usage['filament_id'],
            'grams' => isset($usage['grams']) ? (float) $usage['grams'] : null,
        ], array_values($this->validated('filaments') ?? []));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pieces_ok.lte' => 'As peças boas não podem passar das peças na bandeja.',
            'name.required_without' => 'Informe um nome ou escolha um produto.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $data = [];

        foreach (['name', 'notes'] as $field) {
            if (is_string($this->input($field))) {
                $data[$field] = trim(strip_tags($this->input($field)));
            }
        }

        foreach (['name', 'product_id', 'material_id', 'waste_grams', 'color_changes', 'progress_percent', 'notes'] as $field) {
            if (($data[$field] ?? $this->input($field)) === '') {
                $data[$field] = null;
            }
        }

        $this->merge($data);
    }

    /**
     * Nome vazio usa o nome do produto; opcionais numéricos vazios usam o padrão.
     *
     * @return array<string, mixed>
     */
    public function printJobData(): array
    {
        // Filamentos vão para a baixa de estoque, não para a tabela da bandeja.
        $data = collect($this->validated())->except('filaments')->all();
        $data['waste_grams'] ??= 0;
        $data['color_changes'] ??= 0;
        $data['progress_percent'] ??= 100;

        if (($data['name'] ?? null) === null) {
            $data['name'] = Product::query()->whereKey($data['product_id'])->value('name');
        }

        return $data;
    }
}
