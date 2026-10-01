<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Projetos de demonstração com materiais, pesos, tempos, quantidades e
     * status variados. Margens nulas usam os valores globais.
     *
     * @var list<array<string, mixed>>
     */
    private const PROJECTS = [
        ['name' => 'Suporte para celular', 'material' => 'PLA', 'weight_grams' => 150, 'print_time_minutes' => 135, 'quantity' => 10, 'status' => 'printing', 'description' => 'Suporte articulado de mesa com encaixe universal.'],
        ['name' => 'Vaso geométrico', 'material' => 'PETG', 'weight_grams' => 220, 'print_time_minutes' => 300, 'quantity' => 6, 'status' => 'pending', 'description' => 'Vaso facetado em modo vase, acabamento acetinado.'],
        ['name' => 'Engrenagem de reposição', 'material' => 'ABS', 'weight_grams' => 45, 'print_time_minutes' => 60, 'quantity' => 25, 'status' => 'completed', 'description' => 'Engrenagem helicoidal para batedeira.'],
        ['name' => 'Capa flexível para controle', 'material' => 'TPU', 'weight_grams' => 80, 'print_time_minutes' => 210, 'quantity' => 12, 'status' => 'printing', 'description' => null],
        ['name' => 'Miniatura de RPG', 'material' => 'Resina', 'weight_grams' => 18, 'print_time_minutes' => 150, 'quantity' => 40, 'status' => 'pending', 'description' => 'Miniaturas 32mm com suportes.', 'wholesale_profit_margin' => 45, 'retail_profit_margin' => 120],
        ['name' => 'Organizador de mesa', 'material' => 'PLA', 'weight_grams' => 310, 'print_time_minutes' => 420, 'quantity' => 4, 'status' => 'completed', 'description' => 'Organizador modular com 5 compartimentos.'],
        ['name' => 'Chaveiro personalizado', 'material' => 'PLA', 'weight_grams' => 8, 'print_time_minutes' => 20, 'quantity' => 150, 'status' => 'completed', 'description' => 'Chaveiros com logo para evento.', 'wholesale_profit_margin' => 50, 'retail_profit_margin' => 150],
        ['name' => 'Suporte de headset', 'material' => 'PETG', 'weight_grams' => 190, 'print_time_minutes' => 255, 'quantity' => 8, 'status' => 'pending', 'description' => null],
        ['name' => 'Peça para drone', 'material' => 'ABS', 'weight_grams' => 65, 'print_time_minutes' => 95, 'quantity' => 15, 'status' => 'printing', 'description' => 'Braço reforçado para quadricóptero 5".'],
        ['name' => 'Luminária lua', 'material' => 'PLA', 'weight_grams' => 420, 'print_time_minutes' => 780, 'quantity' => 3, 'status' => 'pending', 'description' => 'Litofania esférica com base para LED.'],
        ['name' => 'Pés antivibração', 'material' => 'TPU', 'weight_grams' => 30, 'print_time_minutes' => 70, 'quantity' => 32, 'status' => 'completed', 'description' => 'Amortecedores para impressora/máquina de lavar.'],
        ['name' => 'Joia em resina', 'material' => 'Resina', 'weight_grams' => 6, 'print_time_minutes' => 90, 'quantity' => 20, 'status' => 'printing', 'description' => 'Pingentes para fundição.', 'retail_profit_margin' => 200],
    ];

    public function run(): void
    {
        $user = User::query()->where('email', 'admin@printcost3d.com')->firstOrFail();
        $materials = Material::query()->pluck('id', 'name');

        foreach (self::PROJECTS as $data) {
            $materialName = $data['material'];
            unset($data['material']);

            $user->projects()->updateOrCreate(
                ['name' => $data['name']],
                [
                    'wholesale_profit_margin' => null,
                    'retail_profit_margin' => null,
                    ...$data,
                    'material_id' => $materials[$materialName],
                ]
            );
        }
    }
}
