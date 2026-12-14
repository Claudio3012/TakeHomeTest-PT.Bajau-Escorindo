<?php

namespace App\Enums;

enum KategoriPrioritas: string
{
    use HasOptions;

    case SangatPrioritas = 'sangat_prioritas';
    case Prioritas = 'prioritas';
    case Dipertimbangkan = 'dipertimbangkan';
    case TidakPrioritas = 'tidak_prioritas';

    public function label(): string
    {
        return match ($this) {
            self::SangatPrioritas => 'Sangat prioritas',
            self::Prioritas => 'Prioritas',
            self::Dipertimbangkan => 'Dipertimbangkan',
            self::TidakPrioritas => 'Tidak prioritas',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::SangatPrioritas => 'red',
            self::Prioritas => 'orange',
            self::Dipertimbangkan => 'blue',
            self::TidakPrioritas => 'gray',
        };
    }
}
