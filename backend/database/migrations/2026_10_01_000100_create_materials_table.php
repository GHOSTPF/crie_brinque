<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            // Preço por kg em R$. Nulo → usa filament_price_kg das configurações.
            $table->decimal('price_per_kg', 12, 2)->nullable();
            // Densidade em g/cm³ (informativa).
            $table->decimal('density', 6, 3)->nullable();
            // Cor em hexadecimal (#RRGGBB) para identificação visual.
            $table->string('color', 7)->nullable();
            $table->boolean('active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('materials');
    }
};
