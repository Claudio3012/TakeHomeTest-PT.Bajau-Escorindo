<?php

namespace App\Enums;

/**
 * Alur status pengajuan:
 *
 *  diajukan ──(operator)──► perlu_perbaikan ──(data diperbaiki)──► diajukan
 *     │
 *     └──(operator: dokumen lengkap)──► terverifikasi
 *                                          │
 *                         (asesor) ┌───────┴────────┐
 *                                  ▼                ▼
 *                          direkomendasikan   tidak_direkomendasikan (final)
 *                                  │
 *                       (hasil survei rumah)
 *                          ┌───────┴───────┐
 *                          ▼               ▼
 *                        layak        tidak_layak   (final)
 */
enum ApplicationStatus: string
{
    use HasOptions;

    case Diajukan = 'diajukan';
    case PerluPerbaikan = 'perlu_perbaikan';
    case Terverifikasi = 'terverifikasi';
    case Direkomendasikan = 'direkomendasikan';
    case TidakDirekomendasikan = 'tidak_direkomendasikan';
    case Layak = 'layak';
    case TidakLayak = 'tidak_layak';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Menunggu verifikasi',
            self::PerluPerbaikan => 'Perlu perbaikan',
            self::Terverifikasi => 'Terverifikasi, menunggu penilaian',
            self::Direkomendasikan => 'Direkomendasikan survei',
            self::TidakDirekomendasikan => 'Tidak direkomendasikan',
            self::Layak => 'Layak menerima bantuan',
            self::TidakLayak => 'Tidak layak',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Diajukan => 'gray',
            self::PerluPerbaikan => 'orange',
            self::Terverifikasi => 'blue',
            self::Direkomendasikan => 'purple',
            self::TidakDirekomendasikan, self::TidakLayak => 'red',
            self::Layak => 'green',
        };
    }

    /** Status di mana data pengajuan masih boleh diubah. */
    public function isEditable(): bool
    {
        return in_array($this, [self::Diajukan, self::PerluPerbaikan, self::Terverifikasi], true);
    }

    public function isFinal(): bool
    {
        return in_array($this, [self::TidakDirekomendasikan, self::Layak, self::TidakLayak], true);
    }
}
