<?php

namespace App\Printers\Contracts;

use App\Printers\PrinterConnection;
use App\Printers\PrinterConnectionException;
use App\Printers\PrinterSnapshot;

/**
 * Lê o estado atual de um tipo de impressora e devolve no formato comum.
 */
interface PrinterDriver
{
    /**
     * @throws PrinterConnectionException
     */
    public function fetch(PrinterConnection $connection): PrinterSnapshot;
}
