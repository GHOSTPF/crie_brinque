<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            // Código interno do produto (opcional, único quando informado).
            $table->string('sku', 40)->nullable()->unique();
            $table->string('category', 60)->nullable();
            $table->text('description')->nullable();
            // Caminho da foto no disco "public" (storage/app/public/products).
            $table->string('photo_path')->nullable();

            // Material principal. Nulo → usa filament_price_kg das configurações.
            $table->foreignId('material_id')->nullable()->constrained()->nullOnDelete();
            $table->string('color', 7)->nullable();

            // Dimensões da peça montada, em milímetros.
            $table->decimal('width_mm', 8, 2)->nullable();
            $table->decimal('height_mm', 8, 2)->nullable();
            $table->decimal('depth_mm', 8, 2)->nullable();

            // Dados de impressão (por unidade).
            $table->decimal('weight_grams', 10, 2);
            $table->unsignedInteger('print_time_minutes');
            $table->unsignedSmallInteger('parts_count')->default(1);
            $table->unsignedTinyInteger('infill_percent')->nullable();
            $table->decimal('layer_height_mm', 4, 2)->nullable();

            // Informações do brinquedo.
            $table->string('age_range', 30)->nullable();

            // Preços de venda. Nulos → preço sugerido pelo cálculo de custos.
            $table->decimal('wholesale_price', 12, 2)->nullable();
            $table->decimal('retail_price', 12, 2)->nullable();

            // Estoque de brinquedos prontos.
            $table->integer('stock_quantity')->default(0);
            $table->unsignedInteger('min_stock')->default(0);

            $table->boolean('active')->default(true)->index();
            $table->timestamps();

            $table->index('name');
            $table->index('category');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE products ADD CONSTRAINT products_weight_positive CHECK (weight_grams > 0)');
            DB::statement('ALTER TABLE products ADD CONSTRAINT products_print_time_positive CHECK (print_time_minutes > 0)');
            DB::statement('ALTER TABLE products ADD CONSTRAINT products_stock_non_negative CHECK (stock_quantity >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
