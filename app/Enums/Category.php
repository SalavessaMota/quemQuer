<?php

namespace App\Enums;

enum Category: string
{
    use HasOptions;

    case Furniture = 'moveis';
    case Clothing = 'roupa';
    case Appliances = 'eletrodomesticos';
    case BabyAndKids = 'bebe-e-crianca';
    case Books = 'livros';
    case HomeAndKitchen = 'casa-e-cozinha';
    case Sports = 'desporto';
    case Other = 'outros';

    public function label(): string
    {
        return match ($this) {
            self::Furniture => 'Móveis',
            self::Clothing => 'Roupa',
            self::Appliances => 'Eletrodomésticos',
            self::BabyAndKids => 'Bebé e criança',
            self::Books => 'Livros',
            self::HomeAndKitchen => 'Casa e cozinha',
            self::Sports => 'Desporto',
            self::Other => 'Outros',
        };
    }
}
