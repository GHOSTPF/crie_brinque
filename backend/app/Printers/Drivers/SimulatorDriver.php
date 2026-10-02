<?php

namespace App\Printers\Drivers;

use App\Printers\Contracts\PrinterDriver;
use App\Printers\PrinterConnection;
use App\Printers\PrinterSnapshot;

/**
 * Impressora falsa: alterna entre imprimindo e livre a cada 10 minutos, com
 * progresso que avança no relógio. Serve para testar as telas.
 */
class SimulatorDriver implements PrinterDriver
{
    public function fetch(PrinterConnection $connection): PrinterSnapshot
    {
        $minute = (int) floor(now()->timestamp / 60);
        $printing = intdiv($minute, 10) % 2 === 0;
        $progress = ($minute % 10) * 10 + 5;

        return new PrinterSnapshot(
            online: true,
            state: $printing ? PrinterSnapshot::PRINTING : PrinterSnapshot::IDLE,
            rawState: $printing ? 'printing' : 'standby',
            progressPercent: $printing ? (float) $progress : null,
            fileName: $printing ? 'polvo_x4.gcode' : null,
            currentLayer: $printing ? (int) round($progress * 1.8) : null,
            totalLayers: $printing ? 180 : null,
            elapsedMinutes: $printing ? $progress * 3 : null,
            remainingMinutes: $printing ? (100 - $progress) * 3 : null,
            jobFilamentGrams: $printing ? 128.0 : null,
            nozzleTemp: $printing ? 220.0 : 26.0,
            nozzleTarget: $printing ? 220.0 : 0.0,
            bedTemp: $printing ? 60.0 : 25.0,
            bedTarget: $printing ? 60.0 : 0.0,
            deviceName: 'Simulador',
            firmware: 'sim-1.0',
            serialNumber: $connection->serialNumber ?? 'SIM0001',
            modelKey: 'bambu_a1',
            modelName: 'Simulador (Bambu Lab A1)',
            bedWidthMm: 256,
            bedDepthMm: 256,
            maxHeightMm: 256,
            slots: [
                ['slot' => 1, 'type' => 'PLA', 'color' => '#10B981', 'loaded' => true],
                ['slot' => 2, 'type' => 'PLA', 'color' => '#EC4899', 'loaded' => true],
                ['slot' => 3, 'type' => 'PETG', 'color' => '#EF4444', 'loaded' => true],
                ['slot' => 4, 'type' => null, 'color' => null, 'loaded' => false],
            ],
            fetchedAt: now(),
        );
    }
}
