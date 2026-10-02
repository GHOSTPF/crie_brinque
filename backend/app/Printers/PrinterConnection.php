<?php

namespace App\Printers;

use App\Enums\PrinterConnectionType;

/**
 * Dados para conectar em uma impressora (salva ou ainda em cadastro).
 */
final readonly class PrinterConnection
{
    public function __construct(
        public PrinterConnectionType $type,
        public ?string $host = null,
        public ?int $port = null,
        public ?string $serialNumber = null,
        public ?string $accessCode = null,
    ) {}

    public function port(): ?int
    {
        return $this->port ?? $this->type->defaultPort();
    }

    /**
     * http://host:porta (sem barra no fim). Usado pelos drivers HTTP.
     */
    public function baseUrl(): string
    {
        $host = str_contains((string) $this->host, ':') ? '['.$this->host.']' : $this->host;

        return 'http://'.$host.':'.$this->port();
    }
}
