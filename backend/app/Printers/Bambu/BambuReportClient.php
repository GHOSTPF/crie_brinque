<?php

namespace App\Printers\Bambu;

use App\Printers\PrinterConnection;
use App\Printers\PrinterConnectionException;

/**
 * Busca o relatório completo ("pushall") de uma Bambu Lab pela rede local.
 * Separado do driver para os testes trocarem o MQTT por um falso.
 */
interface BambuReportClient
{
    /**
     * @return array<string, mixed>  conteúdo da chave "print" do relatório
     *
     * @throws PrinterConnectionException
     */
    public function fetchReport(PrinterConnection $connection, int $timeoutSeconds): array;
}
