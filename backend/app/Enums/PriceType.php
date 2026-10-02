<?php

namespace App\Enums;

/**
 * Tabela de preço aplicada aos itens de um pedido.
 */
enum PriceType: string
{
    case Retail = 'retail';
    case Wholesale = 'wholesale';

    public function label(): string
    {
        return match ($this) {
            self::Retail => 'Varejo',
            self::Wholesale => 'Atacado',
        };
    }
}
