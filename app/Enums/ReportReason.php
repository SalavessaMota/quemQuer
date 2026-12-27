<?php

namespace App\Enums;

enum ReportReason: string
{
    use HasOptions;

    case Prohibited = 'artigo-proibido';
    case AsksForMoney = 'pede-dinheiro';
    case Misleading = 'enganador';
    case Offensive = 'ofensivo';
    case Other = 'outro';

    public function label(): string
    {
        return match ($this) {
            self::Prohibited => 'Artigo proibido ou ilegal',
            self::AsksForMoney => 'Pede dinheiro ou tenta vender',
            self::Misleading => 'Anúncio falso ou enganador',
            self::Offensive => 'Conteúdo ou comportamento ofensivo',
            self::Other => 'Outro motivo',
        };
    }
}
