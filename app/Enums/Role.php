<?php

namespace App\Enums;

enum Role: string
{
    use HasOptions;

    case Operator = 'operator';
    case Asesor = 'asesor';

    public function label(): string
    {
        return match ($this) {
            self::Operator => 'Operator Sekolah',
            self::Asesor => 'Asesor',
        };
    }
}
