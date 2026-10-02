<?php

namespace App\Console\Commands;

use App\Enums\PrinterConnectionType;
use App\Printers\PrinterConnection;
use App\Printers\PrinterConnectionException;
use App\Printers\PrinterIntegrationService;
use Illuminate\Console\Command;

/**
 * Testa uma conexão antes de cadastrar a impressora:
 *
 *   php artisan printers:probe flashforge_http 192.168.0.51 --serial=SNMOMC9900728 --code=12345678
 *   php artisan printers:probe bambu_lan 192.168.0.50 --serial=03919C123456789 --code=12345678
 *   php artisan printers:probe moonraker 192.168.0.52
 */
class PrintersProbeCommand extends Command
{
    protected $signature = 'printers:probe
        {type : bambu_lan, flashforge_http, moonraker ou simulator}
        {host? : IP da impressora}
        {--port= : Porta (padrão do tipo)}
        {--serial= : Número de série}
        {--code= : Access code / check code / API key}
        {--raw : Mostra a leitura completa em JSON}';

    protected $description = 'Testa a conexão com uma impressora sem salvar nada';

    public function handle(PrinterIntegrationService $integration): int
    {
        $type = PrinterConnectionType::tryFrom((string) $this->argument('type'));

        if (! $type || ! $type->connected()) {
            $this->error('Tipo inválido. Use: bambu_lan, flashforge_http, moonraker ou simulator.');

            return self::INVALID;
        }

        $connection = new PrinterConnection(
            type: $type,
            host: $this->argument('host'),
            port: $this->option('port') ? (int) $this->option('port') : null,
            serialNumber: $this->option('serial'),
            accessCode: $this->option('code'),
        );

        $this->line("Conectando ({$type->label()})".($connection->host ? " em {$connection->host}:{$connection->port()}" : '').'...');

        try {
            $snapshot = $integration->probe($connection);
        } catch (PrinterConnectionException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Conectado!');

        if ($this->option('raw')) {
            $this->line((string) json_encode($snapshot->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->table(['Campo', 'Valor'], [
            ['Estado', $snapshot->state.($snapshot->rawState ? " ({$snapshot->rawState})" : '')],
            ['Aparelho', $snapshot->modelName ?? $snapshot->deviceName ?? '—'],
            ['Firmware', $snapshot->firmware ?? '—'],
            ['Bandeja', $snapshot->bedWidthMm ? "{$snapshot->bedWidthMm} × {$snapshot->bedDepthMm} × {$snapshot->maxHeightMm} mm" : '—'],
            ['Progresso', $snapshot->progressPercent !== null ? $snapshot->progressPercent.'%' : '—'],
            ['Arquivo', $snapshot->fileName ?? '—'],
            ['Restante', $snapshot->remainingMinutes !== null ? $snapshot->remainingMinutes.' min' : '—'],
            ['Bico', $snapshot->nozzleTemp !== null ? "{$snapshot->nozzleTemp} / {$snapshot->nozzleTarget} °C" : '—'],
            ['Mesa', $snapshot->bedTemp !== null ? "{$snapshot->bedTemp} / {$snapshot->bedTarget} °C" : '—'],
            ['Filamentos', collect($snapshot->slots)->map(fn ($s) => $s['slot'].': '.($s['type'] ?? 'vazio').' '.($s['color'] ?? ''))->implode(', ') ?: '—'],
        ]);

        return self::SUCCESS;
    }
}
