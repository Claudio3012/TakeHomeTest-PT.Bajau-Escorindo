<?php

namespace App\Enums;

enum StatusRumah: string
{
    use HasOptions;

    case MilikSendiri = 'milik_sendiri';
    case Sewa = 'sewa';
    case Menumpang = 'menumpang';

    public function label(): string
    {
        return match ($this) {
            self::MilikSendiri => 'Milik sendiri',
            self::Sewa => 'Sewa / kontrak',
            self::Menumpang => 'Menumpang (keluarga / lainnya)',
        };
    }
}
