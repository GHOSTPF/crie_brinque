<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            // Quem registrou o pedido.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 150);
            $table->string('customer_phone', 30)->nullable();
            $table->string('customer_email', 150)->nullable();
            // Tabela de preço usada como padrão nos itens: retail | wholesale.
            $table->string('price_type', 20)->default('retail');
            $table->string('status', 20)->default('pending');
            $table->date('due_date')->nullable();
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('shipping', 12, 2)->default(0);
            $table->text('notes')->nullable();
            // Preenchido quando o pedido baixou o estoque de brinquedos (entrega).
            $table->timestamp('stock_deducted_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('customer_name');
            $table->index('due_date');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            // Preço unitário congelado no momento do pedido.
            $table->decimal('unit_price', 12, 2);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index('product_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_check CHECK (status IN ('pending', 'in_production', 'ready', 'delivered', 'cancelled'))");
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_price_type_check CHECK (price_type IN ('retail', 'wholesale'))");
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_quantity_positive CHECK (quantity > 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
