<?php

namespace App\Console\Commands;

use App\Enums\PrinterConnectionType;
use App\Models\Printer;
use App\Printers\PrinterIntegrationService;
use Illuminate\Console\Command;

/**
 * Lê as impressoras cadastradas com conexão e mostra o resultado.
 *
 *   php artisan printers:status        (todas)
 *   php artisan printers:status 1 3    (só as de id 1 e 3)
 */
class PrintersStatusCommand extends Command
{
    protected $signature = 'printers:status {printer?* : IDs das impressoras}';

    protected $description = 'Conecta nas impressoras cadastradas e mostra o status atual';

    public function handle(PrinterIntegrationService $integration): int
    {
        $printers = Printer::query()
            ->where('connection_type', '!=', PrinterConnectionType::Manual->value)
            ->when($this->argument('printer'), fn ($q, $ids) => $q->whereKey($ids))
            ->orderBy('name')
            ->get();

        if ($printers->isEmpty()) {
            $this->warn('Nenhuma impressora com conexão configurada.');

            return self::SUCCESS;
        }

        $rows = [];
        $failed = 0;

        foreach ($printers as $printer) {
            $this->line("Conectando em {$printer->name} ({$printer->connection_type->label()})...");
            $snapshot = $integration->refresh($printer);

            if (! $snapshot->online) {
                $failed++;
            }

            $rows[] = [
                $printer->id,
                $printer->name,
                $snapshot->online ? '<info>online</info>' : '<error>offline</error>',
                $snapshot->state,
                $snapshot->progressPercent !== null ? $snapshot->progressPercent.'%' : '—',
                $snapshot->fileName ?? '—',
                $snapshot->nozzleTemp !== null ? $snapshot->nozzleTemp.' / '.$snapshot->bedTemp.' °C' : '—',
                $snapshot->error ?? '',
            ];
        }

        $this->table(['ID', 'Impressora', 'Conexão', 'Estado', 'Progresso', 'Arquivo', 'Bico / mesa', 'Erro'], $rows);

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
