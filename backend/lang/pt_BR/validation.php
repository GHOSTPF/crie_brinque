<?php

/*
| Mensagens de validação em português (subconjunto utilizado pela API).
| Regras não listadas aqui usam o fallback em inglês do framework.
*/

return [
    'accepted' => 'O campo :attribute deve ser aceito.',
    'array' => 'O campo :attribute deve ser uma lista.',
    'boolean' => 'O campo :attribute deve ser verdadeiro ou falso.',
    'decimal' => 'O campo :attribute deve ter :decimal casas decimais.',
    'email' => 'O campo :attribute deve ser um e-mail válido.',
    'enum' => 'O valor selecionado para :attribute é inválido.',
    'exists' => 'O valor selecionado para :attribute é inválido.',
    'gt' => [
        'numeric' => 'O campo :attribute deve ser maior que :value.',
        'string' => 'O campo :attribute deve ter mais de :value caracteres.',
    ],
    'in' => 'O valor selecionado para :attribute é inválido.',
    'integer' => 'O campo :attribute deve ser um número inteiro.',
    'max' => [
        'array' => 'O campo :attribute não pode ter mais de :max itens.',
        'numeric' => 'O campo :attribute não pode ser maior que :max.',
        'string' => 'O campo :attribute não pode ter mais de :max caracteres.',
    ],
    'min' => [
        'array' => 'O campo :attribute deve ter pelo menos :min itens.',
        'numeric' => 'O campo :attribute deve ser no mínimo :min.',
        'string' => 'O campo :attribute deve ter pelo menos :min caracteres.',
    ],
    'numeric' => 'O campo :attribute deve ser um número.',
    'regex' => 'O formato do campo :attribute é inválido.',
    'required' => 'O campo :attribute é obrigatório.',
    'string' => 'O campo :attribute deve ser um texto.',
    'unique' => 'Já existe um registro com este :attribute.',

    'attributes' => [
        'name' => 'nome',
        'email' => 'e-mail',
        'password' => 'senha',
        'description' => 'descrição',
        'material_id' => 'material',
        'weight_grams' => 'peso (g)',
        'print_time_minutes' => 'tempo de impressão',
        'quantity' => 'quantidade',
        'status' => 'status',
        'wholesale_profit_margin' => 'margem de atacado',
        'retail_profit_margin' => 'margem de varejo',
        'price_per_kg' => 'preço por kg',
        'density' => 'densidade',
        'color' => 'cor',
        'active' => 'ativo',
        'hourly_rate' => 'valor hora',
        'filament_price_kg' => 'preço do filamento por kg',
        'electricity_price_kwh' => 'preço da energia (kWh)',
        'printer_power_watts' => 'potência da impressora',
        'maintenance_rate' => 'taxa de manutenção',
        'search' => 'busca',
        'material' => 'material',
    ],
];
