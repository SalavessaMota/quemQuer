<?php

namespace App\Enums;

enum RatingOutcome: string
{
    use HasOptions;

    case Good = 'correu-bem';
    case NoShow = 'nao-apareceu';
    case Bad = 'correu-mal';

    public function label(): string
    {
        return match ($this) {
            self::Good => 'Correu bem',
            self::NoShow => 'Não apareceu',
            self::Bad => 'Correu mal',
        };
    }
}
