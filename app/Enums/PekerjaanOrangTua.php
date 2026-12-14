<?php

namespace App\Enums;

enum PekerjaanOrangTua: string
{
    use HasOptions;

    case TidakBekerja = 'tidak_bekerja';
    case BuruhHarian = 'buruh_harian';
    case PetaniNelayan = 'petani_nelayan';
    case PedagangKecil = 'pedagang_kecil';
    case KaryawanSwasta = 'karyawan_swasta';
    case Wiraswasta = 'wiraswasta';
    case PnsTniPolri = 'pns_tni_polri';

    public function label(): string
    {
        return match ($this) {
            self::TidakBekerja => 'Tidak bekerja',
            self::BuruhHarian => 'Buruh harian / serabutan',
            self::PetaniNelayan => 'Petani / nelayan',
            self::PedagangKecil => 'Pedagang kecil / UMKM',
            self::KaryawanSwasta => 'Karyawan swasta',
            self::Wiraswasta => 'Wiraswasta / pengusaha',
            self::PnsTniPolri => 'PNS / TNI / Polri / BUMN',
        };
    }
}
