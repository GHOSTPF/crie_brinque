<?php

namespace App\Http\Requests\Concerns;

use App\Enums\PrinterConnectionType;
use App\Printers\LocalNetwork;
use App\Printers\PrinterConnection;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Regras dos dados de conexão (cadastro da impressora e busca pela rede).
 */
trait ValidatesPrinterConnection
{
    /**
     * @param  bool  $hasStoredCode  a impressora já tem access code salvo (pode vir vazio)
     * @return array<string, mixed>
     */
    protected function connectionRules(bool $hasStoredCode = false): array
    {
        $type = PrinterConnectionType::tryFrom((string) $this->input('connection_type'));

        return [
            'connection_type' => ['required', Rule::in(PrinterConnectionType::availableValues())],
            'host' => [
                'nullable',
                Rule::requiredIf(fn () => $type?->requiresHost() ?? false),
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) {
                    if (! is_string($value) || ! LocalNetwork::isValidHost($value)) {
                        $fail('Informe um IP (ex.: 192.168.0.50) ou nome de rede válido.');
                    } elseif (! LocalNetwork::allows($value)) {
                        $fail('Use um endereço da rede local (192.168.x.x, 10.x.x.x, 172.16-31.x.x ou *.local).');
                    }
                },
            ],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'serial_number' => [
                'nullable',
                Rule::requiredIf(fn () => $type?->requiresSerial() ?? false),
                'string',
                'max:60',
                'regex:/^[A-Za-z0-9_-]+$/',
            ],
            'access_code' => [
                'nullable',
                Rule::requiredIf(fn () => ($type?->requiresAccessCode() ?? false) && ! $hasStoredCode),
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function connectionMessages(): array
    {
        return [
            'host.required' => 'Informe o IP da impressora.',
            'serial_number.required' => 'Informe o número de série.',
            'serial_number.regex' => 'O número de série tem só letras e números.',
            'access_code.required' => 'Informe o código de acesso da impressora.',
        ];
    }

    protected function prepareConnection(): void
    {
        $data = [];

        foreach (['host', 'serial_number', 'access_code'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $data[$field] = trim($value) === '' ? null : trim($value);
            }
        }

        if ($this->input('port') === '') {
            $data['port'] = null;
        }

        if ($this->input('connection_type') === null || $this->input('connection_type') === '') {
            $data['connection_type'] = PrinterConnectionType::Manual->value;
        }

        $this->merge($data);
    }

    protected function connectionFromInput(?string $storedCode = null): PrinterConnection
    {
        return new PrinterConnection(
            type: PrinterConnectionType::from((string) $this->validated('connection_type')),
            host: $this->validated('host'),
            port: $this->validated('port') !== null ? (int) $this->validated('port') : null,
            serialNumber: $this->validated('serial_number'),
            accessCode: $this->validated('access_code') ?? $storedCode,
        );
    }
}
