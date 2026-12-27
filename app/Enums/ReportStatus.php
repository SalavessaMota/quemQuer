<?php

namespace App\Enums;

enum ReportStatus: string
{
    use HasOptions;

    case Open = 'aberta';
    case Resolved = 'resolvida';
    case Dismissed = 'rejeitada';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberta',
            self::Resolved => 'Resolvida',
            self::Dismissed => 'Rejeitada',
        };
    }
}
