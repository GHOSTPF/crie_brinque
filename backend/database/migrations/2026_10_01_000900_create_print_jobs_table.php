<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cada registro é UMA bandeja impressa (com sucesso, parcial ou falha).
        Schema::create('print_jobs', function (Blueprint $table) {
            $table->id();
            // Impressora com histórico não pode ser excluída (desative-a).
            $table->foreignId('printer_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            // Material da bandeja. Nulo → filament_price_kg das configurações.
            $table->foreignId('material_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->date('printed_at');

            // Peças na bandeja e quantas saíram boas (falhas = planejadas − boas).
            $table->unsignedInteger('pieces_planned');
            $table->unsignedInteger('pieces_ok');
            $table->decimal('grams_per_piece', 10, 2);
            // Suportes, brim, torre de purga etc. da bandeja inteira (fatiador).
            $table->decimal('waste_grams', 10, 2)->default(0);
            // Trocas de cor (cada uma descarta purge_grams_per_change da impressora).
            $table->unsignedInteger('color_changes')->default(0);
            // Tempo previsto da bandeja completa, em minutos.
            $table->unsignedInteger('print_time_minutes');
            // Quanto da bandeja chegou a imprimir (falha no meio → < 100).
            $table->unsignedTinyInteger('progress_percent')->default(100);

            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('printed_at');
            $table->index('printer_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE print_jobs ADD CONSTRAINT print_jobs_pieces_valid CHECK (pieces_planned > 0 AND pieces_ok <= pieces_planned)');
            DB::statement('ALTER TABLE print_jobs ADD CONSTRAINT print_jobs_progress_valid CHECK (progress_percent BETWEEN 1 AND 100)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('print_jobs');
    }
};
