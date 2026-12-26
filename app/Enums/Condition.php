<?php

namespace App\Enums;

enum Condition: string
{
    use HasOptions;

    case New = 'novo';
    case LikeNew = 'como-novo';
    case Used = 'usado';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Novo',
            self::LikeNew => 'Como novo',
            self::Used => 'Usado',
        };
    }
}
