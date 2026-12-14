<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Data sintetis dengan korelasi yang masuk akal: keluarga "miskin" cenderung
 * berpenghasilan rendah, listrik kecil, rumah menumpang/sewa, dan sebaliknya.
 */
class ApplicationFactory extends Factory
{
    public function definition(): array
    {
        $profil = fake()->randomElement([...array_fill(0, 35, 'miskin'), ...array_fill(0, 35, 'rentan'), ...array_fill(0, 30, 'mampu')]);

        return [
            'student_id' => Student::factory(),
            ...self::economicData($profil),
            'status' => 'diajukan',
        ];
    }

    public function profil(string $profil): static
    {
        return $this->state(fn () => self::economicData($profil));
    }

    public static function economicData(string $profil): array
    {
        $f = fake();
        $rp = fn (int $min, int $max) => (int) (round($f->numberBetween($min, $max) / 50_000) * 50_000);

        $d = match ($profil) {
            'miskin' => [
                'pekerjaan_orang_tua' => $f->randomElement(['tidak_bekerja', 'buruh_harian', 'buruh_harian', 'petani_nelayan', 'pedagang_kecil']),
                'penghasilan_ayah' => $rp(0, 2_000_000),
                'penghasilan_ibu' => $f->boolean(40) ? $rp(200_000, 1_000_000) : 0,
                'jumlah_anggota_keluarga' => $f->numberBetween(4, 8),
                'status_rumah' => $f->randomElement(['menumpang', 'sewa', 'sewa', 'milik_sendiri']),
                'daya_listrik' => $f->randomElement([450, 450, 900]),
                'penerima_program' => $f->boolean(70),
            ],
            'rentan' => [
                'pekerjaan_orang_tua' => $f->randomElement(['buruh_harian', 'pedagang_kecil', 'karyawan_swasta', 'petani_nelayan']),
                'penghasilan_ayah' => $rp(2_000_000, 4_000_000),
                'penghasilan_ibu' => $f->boolean(50) ? $rp(500_000, 2_000_000) : 0,
                'jumlah_anggota_keluarga' => $f->numberBetween(3, 6),
                'status_rumah' => $f->randomElement(['sewa', 'milik_sendiri', 'milik_sendiri']),
                'daya_listrik' => $f->randomElement([900, 900, 1300]),
                'penerima_program' => $f->boolean(25),
            ],
            default => [
                'pekerjaan_orang_tua' => $f->randomElement(['karyawan_swasta', 'wiraswasta', 'pns_tni_polri']),
                'penghasilan_ayah' => $rp(4_000_000, 10_000_000),
                'penghasilan_ibu' => $f->boolean(50) ? $rp(2_000_000, 6_000_000) : 0,
                'jumlah_anggota_keluarga' => $f->numberBetween(3, 5),
                'status_rumah' => 'milik_sendiri',
                'daya_listrik' => $f->randomElement([1300, 2200]),
                'penerima_program' => $f->boolean(3),
            ],
        };

        $d['status_orang_tua'] = $f->randomElement([...array_fill(0, 14, 'lengkap'), 'yatim', 'yatim', 'piatu', 'yatim_piatu']);
        // Jaga konsistensi: yatim => tidak ada penghasilan ayah, dst.
        if (in_array($d['status_orang_tua'], ['yatim', 'yatim_piatu'])) {
            $d['penghasilan_ayah'] = 0;
        }
        if (in_array($d['status_orang_tua'], ['piatu', 'yatim_piatu'])) {
            $d['penghasilan_ibu'] = 0;
        }

        $d['nomor_sktm'] = '474/'.$f->numberBetween(100, 999).'/KEL-'.$f->randomElement(['KD', 'CR', 'PG', 'LG']).'/'.now()->year;

        return $d;
    }
}
