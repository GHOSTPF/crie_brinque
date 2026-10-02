<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Histórico do estoque de filamento (baixas de impressões, estornos e ajustes).
        Schema::create('filament_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('filament_id')->constrained()->cascadeOnDelete();
            // Impressão que gerou a baixa/estorno (mantém o histórico se ela for excluída).
            $table->foreignId('print_job_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Variação em gramas: negativa = consumo, positiva = entrada/estorno.
            $table->decimal('grams', 12, 2);
            // Peso total do item após o movimento (rolos fechados + rolo aberto).
            $table->decimal('balance_after_grams', 14, 2);
            $table->string('reason', 150);
            $table->timestamps();

            $table->index(['filament_id', 'created_at']);
        });

        // Filamentos gastos em cada bandeja (vários na impressão multicor).
        Schema::create('print_job_filaments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('print_job_id')->constrained()->cascadeOnDelete();
            $table->foreignId('filament_id')->nullable()->constrained()->nullOnDelete();
            // Gramas baixadas do estoque.
            $table->decimal('grams', 10, 2);
            // true = recebe o restante do total da bandeja (recalculado ao editar).
            $table->boolean('auto')->default(false);
            $table->timestamps();

            $table->unique(['print_job_id', 'filament_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_job_filaments');
        Schema::dropIfExists('filament_movements');
    }
};
