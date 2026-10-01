<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained()->restrictOnDelete();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->decimal('weight_grams', 10, 2);
            $table->unsignedInteger('print_time_minutes');
            $table->unsignedInteger('quantity')->default(1);
            $table->string('status', 20)->default('pending');
            // Margens específicas do projeto (%). Nulo → usa a margem global.
            $table->decimal('wholesale_profit_margin', 7, 2)->nullable();
            $table->decimal('retail_profit_margin', 7, 2)->nullable();
            $table->timestamps();

            $table->index('name');
            $table->index('status');
            $table->index('material_id');
            $table->index(['user_id', 'status']);
        });

        // Integridade no próprio banco, além da validação da aplicação.
        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_status_check CHECK (status IN ('pending', 'printing', 'completed'))");
        DB::statement('ALTER TABLE projects ADD CONSTRAINT projects_weight_positive CHECK (weight_grams > 0)');
        DB::statement('ALTER TABLE projects ADD CONSTRAINT projects_print_time_positive CHECK (print_time_minutes > 0)');
        DB::statement('ALTER TABLE projects ADD CONSTRAINT projects_quantity_positive CHECK (quantity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
