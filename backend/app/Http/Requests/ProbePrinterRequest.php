<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesPrinterConnection;
use App\Models\Printer;
use App\Printers\PrinterConnection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Busca os dados direto da impressora antes de salvar o cadastro.
 * Com printer_id, um access code vazio usa o que já está salvo.
 */
class ProbePrinterRequest extends FormRequest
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
            'printer_id' => ['nullable', 'integer', Rule::exists('printers', 'id')],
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

    protected function prepareForValidation(): void
    {
        $this->prepareConnection();
    }

    public function connection(): PrinterConnection
    {
        return $this->connectionFromInput($this->storedPrinter()?->access_code);
    }

    private function storedPrinter(): ?Printer
    {
        $id = $this->input('printer_id');

        return is_numeric($id) ? Printer::query()->find((int) $id) : null;
    }
}
