<?php

namespace App\Printers;

use RuntimeException;

/**
 * Falha ao conversar com a impressora. A mensagem é exibida ao usuário.
 */
class PrinterConnectionException extends RuntimeException
{
    public static function unreachable(string $host, ?int $port, ?string $detail = null): self
    {
        $where = $port ? "{$host}:{$port}" : $host;

        return new self("Não foi possível conectar em {$where}. Verifique o IP, se a impressora está ligada e na mesma rede".($detail ? " ({$detail})." : '.'));
    }

    public static function unauthorized(string $what): self
    {
        return new self("A impressora recusou a conexão: confira {$what}.");
    }

    public static function invalidResponse(string $detail): self
    {
        return new self("A impressora respondeu em um formato inesperado: {$detail}.");
    }
}
