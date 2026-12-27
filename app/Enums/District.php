<?php

namespace App\Enums;

enum District: string
{
    use HasOptions;

    case Aveiro = 'aveiro';
    case Beja = 'beja';
    case Braga = 'braga';
    case Braganca = 'braganca';
    case CasteloBranco = 'castelo-branco';
    case Coimbra = 'coimbra';
    case Evora = 'evora';
    case Faro = 'faro';
    case Guarda = 'guarda';
    case Leiria = 'leiria';
    case Lisboa = 'lisboa';
    case Portalegre = 'portalegre';
    case Porto = 'porto';
    case Santarem = 'santarem';
    case Setubal = 'setubal';
    case VianaDoCastelo = 'viana-do-castelo';
    case VilaReal = 'vila-real';
    case Viseu = 'viseu';
    case Acores = 'acores';
    case Madeira = 'madeira';

    public function label(): string
    {
        return match ($this) {
            self::Aveiro => 'Aveiro',
            self::Beja => 'Beja',
            self::Braga => 'Braga',
            self::Braganca => 'Bragança',
            self::CasteloBranco => 'Castelo Branco',
            self::Coimbra => 'Coimbra',
            self::Evora => 'Évora',
            self::Faro => 'Faro',
            self::Guarda => 'Guarda',
            self::Leiria => 'Leiria',
            self::Lisboa => 'Lisboa',
            self::Portalegre => 'Portalegre',
            self::Porto => 'Porto',
            self::Santarem => 'Santarém',
            self::Setubal => 'Setúbal',
            self::VianaDoCastelo => 'Viana do Castelo',
            self::VilaReal => 'Vila Real',
            self::Viseu => 'Viseu',
            self::Acores => 'Açores',
            self::Madeira => 'Madeira',
        };
    }
}
