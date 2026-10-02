<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Cria apenas o cabeçalho do pedido; os itens são adicionados nos testes.
 *
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->optional()->phoneNumber(),
            'customer_email' => null,
            'price_type' => 'retail',
            'status' => 'pending',
            'due_date' => null,
            'discount' => 0,
            'shipping' => 0,
            'notes' => null,
        ];
    }
}
