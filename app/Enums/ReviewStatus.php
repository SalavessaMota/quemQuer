<?php

namespace App\Enums;

enum ReviewStatus: string
{
    use HasOptions;

    case Approved = 'aprovado';
    case Pending = 'em-revisao';
    case Removed = 'removido';

    public function label(): string
    {
        return match ($this) {
            self::Approved => 'Aprovada',
            self::Pending => 'Em revisão',
            self::Removed => 'Removida',
        };
    }
}
