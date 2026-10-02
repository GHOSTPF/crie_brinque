<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('filaments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('brand', 60)->nullable();
            // Tipo do filamento (PLA, PETG...). Opcional.
            $table->foreignId('material_id')->nullable()->constrained()->nullOnDelete();
            $table->string('color_name', 40);
            $table->string('color_hex', 7)->nullable();
            // Diâmetro do fio em mm (1,75 ou 2,85).
            $table->decimal('diameter_mm', 4, 2)->default(1.75);
            // Peso líquido de cada rolo em gramas.
            $table->decimal('spool_weight_grams', 10, 2)->default(1000);
            // Rolos fechados em estoque.
            $table->unsignedInteger('quantity')->default(0);
            // Gramas restantes no rolo aberto (em uso).
            $table->decimal('open_spool_grams', 10, 2)->default(0);
            // Alerta de estoque baixo (em rolos fechados).
            $table->unsignedInteger('min_quantity')->default(0);
            $table->decimal('price_per_spool', 12, 2)->nullable();
            $table->string('location', 60)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('name');
            $table->index('material_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE filaments ADD CONSTRAINT filaments_spool_weight_positive CHECK (spool_weight_grams > 0)');
            DB::statement('ALTER TABLE filaments ADD CONSTRAINT filaments_open_spool_non_negative CHECK (open_spool_grams >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('filaments');
    }
};
