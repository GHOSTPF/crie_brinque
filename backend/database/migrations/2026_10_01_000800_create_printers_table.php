<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('printers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            // Modelo pré-cadastrado (App\Support\PrinterModels) ou "custom".
            $table->string('model', 40)->default('custom');
            $table->string('brand', 60)->nullable();

            // Área útil da bandeja (mesa), em milímetros.
            $table->decimal('bed_width_mm', 7, 2);
            $table->decimal('bed_depth_mm', 7, 2);
            $table->decimal('max_height_mm', 7, 2);
            // Faixa da borda que não é usada (clipes, purga da A1, skirt...).
            $table->decimal('edge_margin_mm', 6, 2)->default(5);

            // Consumo médio e valor da hora. Nulos → parâmetros globais.
            $table->decimal('power_watts', 8, 2)->nullable();
            $table->decimal('hourly_rate', 10, 2)->nullable();

            // Multicor: posições (AMS/IFS/cabeças) e filamento descartado por troca.
            $table->unsignedTinyInteger('color_slots')->default(1);
            $table->decimal('purge_grams_per_change', 8, 2)->default(0);

            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('name');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE printers ADD CONSTRAINT printers_bed_positive CHECK (bed_width_mm > 0 AND bed_depth_mm > 0 AND max_height_mm > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('printers');
    }
};
