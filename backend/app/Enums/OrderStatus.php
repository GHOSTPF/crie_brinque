<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case InProduction = 'in_production';
    case Ready = 'ready';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::InProduction => 'Em produção',
            self::Ready => 'Pronto',
            self::Delivered => 'Entregue',
            self::Cancelled => 'Cancelado',
        };
    }

    /**
     * Status exibidos na aba "Abertos".
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::InProduction, self::Ready];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
