<?php

namespace App\Enums;

enum InterestStatus: string
{
    use HasOptions;

    case Pending = 'pendente';
    case Accepted = 'aceite';
    case Declined = 'recusado';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Accepted => 'Aceite',
            self::Declined => 'Recusado',
        };
    }
}
