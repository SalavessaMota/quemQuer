<?php

namespace App\Enums;

enum ItemStatus: string
{
    use HasOptions;

    case Available = 'disponivel';
    case Reserved = 'reservado';
    case Donated = 'doado';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Disponível',
            self::Reserved => 'Reservado',
            self::Donated => 'Doado',
        };
    }
}
