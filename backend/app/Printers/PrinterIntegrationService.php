<?php

namespace App\Printers;

use App\Enums\PrinterConnectionType;
use App\Models\Printer;
use App\Printers\Contracts\PrinterDriver;
use App\Printers\Drivers\BambuLanDriver;
use App\Printers\Drivers\FlashforgeDriver;
use App\Printers\Drivers\MoonrakerDriver;
use App\Printers\Drivers\SimulatorDriver;
use App\Support\PrinterModels;
use Illuminate\Contracts\Container\Container;

/**
 * Ponto único de conversa com as impressoras: escolhe o driver, protege
 * a rede e guarda a última leitura.
 */
class PrinterIntegrationService
{
    public function __construct(private readonly Container $container) {}

    public function driver(PrinterConnectionType $type): PrinterDriver
    {
        $class = match ($type) {
            PrinterConnectionType::BambuLan => BambuLanDriver::class,
            PrinterConnectionType::FlashforgeHttp => FlashforgeDriver::class,
            PrinterConnectionType::Moonraker => MoonrakerDriver::class,
            PrinterConnectionType::Simulator => SimulatorDriver::class,
            PrinterConnectionType::Manual => throw new PrinterConnectionException('Esta impressora está cadastrada sem conexão.'),
        };

        return $this->container->make($class);
    }

    /**
     * Lê a impressora (sem salvar nada). Usado no cadastro e no teste de conexão.
     *
     * @throws PrinterConnectionException
     */
    public function probe(PrinterConnection $connection): PrinterSnapshot
    {
        if ($connection->type === PrinterConnectionType::Simulator && ! config('printers.simulator')) {
            throw new PrinterConnectionException('O simulador está desligado neste ambiente.');
        }

        if ($connection->type->requiresHost() && ! LocalNetwork::allows((string) $connection->host)) {
            throw new PrinterConnectionException('Endereço fora da rede local. Use o IP da impressora (ex.: 192.168.0.50).');
        }

        return $this->driver($connection->type)->fetch($connection);
    }

    /**
     * Status ao vivo de uma impressora cadastrada. Em caso de falha devolve
     * uma leitura "offline" e mantém a última leitura boa no banco.
     */
    public function refresh(Printer $printer): PrinterSnapshot
    {
        try {
            $snapshot = $this->probe($printer->connection());
        } catch (PrinterConnectionException $e) {
            $printer->forceFill(['last_error' => mb_substr($e->getMessage(), 0, 255)])->save();

            return PrinterSnapshot::offline($e->getMessage());
        }

        $printer->forceFill([
            'last_status' => $snapshot->toArray(),
            'last_seen_at' => now(),
            'last_error' => null,
        ])->save();

        return $snapshot;
    }

    /**
     * Dados para pré-preencher o cadastro a partir do que a impressora informou
     * (com o modelo reconhecido, completa com os dados de PrinterModels).
     *
     * @return array<string, mixed>
     */
    public function suggestion(PrinterSnapshot $snapshot): array
    {
        $preset = $snapshot->modelKey ? (PrinterModels::MODELS[$snapshot->modelKey] ?? null) : null;

        $name = $preset ? $preset['brand'].' '.$preset['name'] : ($snapshot->modelName ?? $snapshot->deviceName);

        return array_filter([
            'name' => $name,
            'model' => $preset ? $snapshot->modelKey : PrinterModels::CUSTOM,
            'brand' => $preset['brand'] ?? null,
            'bed_width_mm' => $snapshot->bedWidthMm ?? $preset['bed_width_mm'] ?? null,
            'bed_depth_mm' => $snapshot->bedDepthMm ?? $preset['bed_depth_mm'] ?? null,
            'max_height_mm' => $snapshot->maxHeightMm ?? $preset['max_height_mm'] ?? null,
            'edge_margin_mm' => $preset['edge_margin_mm'] ?? null,
            'power_watts' => $preset['power_watts'] ?? null,
            'color_slots' => $preset['color_slots'] ?? (count($snapshot->slots) ?: null),
            'purge_grams_per_change' => $preset['purge_grams_per_change'] ?? null,
            'serial_number' => $snapshot->serialNumber,
        ], fn ($value) => $value !== null);
    }
}
