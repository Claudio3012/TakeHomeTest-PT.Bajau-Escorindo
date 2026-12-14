<?php

namespace App\Enums;

enum StatusOrangTua: string
{
    use HasOptions;

    case Lengkap = 'lengkap';
    case Yatim = 'yatim';
    case Piatu = 'piatu';
    case YatimPiatu = 'yatim_piatu';

    public function label(): string
    {
        return match ($this) {
            self::Lengkap => 'Orang tua lengkap',
            self::Yatim => 'Yatim (ayah meninggal)',
            self::Piatu => 'Piatu (ibu meninggal)',
            self::YatimPiatu => 'Yatim piatu',
        };
    }
}
