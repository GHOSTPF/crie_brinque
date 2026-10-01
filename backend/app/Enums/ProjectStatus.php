<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Pending = 'pending';
    case Printing = 'printing';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Printing => 'Em andamento',
            self::Completed => 'Concluído',
        };
    }

    /**
     * Status exibidos na aba "Ativos".
     *
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Printing, self::Pending];
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
