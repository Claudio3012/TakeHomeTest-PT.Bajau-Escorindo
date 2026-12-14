<?php

namespace App\Services;

use App\Enums\KategoriPrioritas;
use App\Enums\PekerjaanOrangTua;
use App\Enums\StatusOrangTua;
use App\Models\Application;

/**
 * Penilaian awal (pre-assessment) berbasis aturan yang transparan.
 *
 * Setiap kriteria menghasilkan poin sesuai config/bantuan.php sehingga
 * hasilnya konsisten untuk semua siswa dan bisa dijelaskan ke asesor
 * maupun orang tua (tidak ada "black box").
 */
class ScoringService
{
    /**
     * @return array{skor:int, kategori:KategoriPrioritas, rincian:array<int,array>, flags:array<int,array>}
     */
    public function evaluate(Application $app): array
    {
        $cfg = config('bantuan.bobot');
        $perKapita = $app->penghasilanPerKapita();
        $anggota = $app->jumlah_anggota_keluarga;

        $rincian = [
            $this->item(
                'Penghasilan per kapita',
                'Rp '.number_format($perKapita, 0, ',', '.').'/bulan',
                $this->tierMax($cfg['penghasilan_per_kapita']['tier'], $perKapita),
                $cfg['penghasilan_per_kapita']['maks'],
            ),
            $this->item(
                'Jumlah anggota keluarga',
                $anggota.' orang',
                $this->tierMin($cfg['anggota_keluarga']['tier_min'], $anggota),
                $cfg['anggota_keluarga']['maks'],
            ),
            $this->item(
                'Status orang tua',
                $app->status_orang_tua->label(),
                $cfg['status_orang_tua']['nilai'][$app->status_orang_tua->value] ?? 0,
                $cfg['status_orang_tua']['maks'],
            ),
            $this->item(
                'Pekerjaan orang tua',
                $app->pekerjaan_orang_tua->label(),
                $cfg['pekerjaan_orang_tua']['nilai'][$app->pekerjaan_orang_tua->value] ?? 0,
                $cfg['pekerjaan_orang_tua']['maks'],
            ),
            $this->item(
                'Status tempat tinggal',
                $app->status_rumah->label(),
                $cfg['status_rumah']['nilai'][$app->status_rumah->value] ?? 0,
                $cfg['status_rumah']['maks'],
            ),
            $this->item(
                'Daya listrik',
                $app->daya_listrik >= 2200 ? '≥ 2.200 VA' : number_format($app->daya_listrik, 0, ',', '.').' VA',
                $cfg['daya_listrik']['nilai'][$app->daya_listrik] ?? 0,
                $cfg['daya_listrik']['maks'],
            ),
            $this->item(
                'Penerima KIP / PKH / KKS',
                $app->penerima_program ? 'Ya' : 'Tidak',
                $app->penerima_program ? $cfg['program_pemerintah']['maks'] : 0,
                $cfg['program_pemerintah']['maks'],
            ),
        ];

        $skor = (int) array_sum(array_column($rincian, 'poin'));

        return [
            'skor' => $skor,
            'kategori' => $this->kategori($skor),
            'rincian' => $rincian,
            'flags' => $this->flags($app, $skor),
        ];
    }

    /** Hitung lalu simpan hasil penilaian ke model (belum di-save). */
    public function apply(Application $app): Application
    {
        $hasil = $this->evaluate($app);

        $app->forceFill([
            'skor' => $hasil['skor'],
            'kategori' => $hasil['kategori'],
            'rincian_skor' => $hasil['rincian'],
            'flags' => $hasil['flags'],
        ]);

        return $app;
    }

    public function kategori(int $skor): KategoriPrioritas
    {
        $tiers = config('bantuan.kategori');
        krsort($tiers);
        foreach ($tiers as $min => $kategori) {
            if ($skor >= $min) {
                return KategoriPrioritas::from($kategori);
            }
        }

        return KategoriPrioritas::TidakPrioritas;
    }

    /**
     * Pemeriksaan konsistensi data. Flag tidak mengurangi skor, tetapi
     * mencegah sistem menyarankan survei otomatis sehingga asesor wajib
     * melihat kasus tersebut secara manual.
     *
     * Flag sengaja dibatasi pada data yang SALING BERTENTANGAN (bukan sekadar
     * "keluarga mampu" — itu sudah tercermin di skor rendah), supaya daftar
     * yang perlu dicek manual tetap pendek dan bermakna.
     *
     * @return array<int,array{kode:string,pesan:string}>
     */
    public function flags(Application $app, ?int $skor = null): array
    {
        $cfg = config('bantuan.flag');
        $flags = [];
        $total = $app->totalPenghasilan();
        $add = function (string $kode, string $pesan) use (&$flags) {
            $flags[] = ['kode' => $kode, 'pesan' => $pesan];
        };

        if ($app->daya_listrik >= 2200 && $app->penghasilanPerKapita() <= $cfg['per_kapita_rendah_listrik_besar']) {
            $add('listrik_tidak_sesuai', 'Daya listrik ≥ 2.200 VA tidak sejalan dengan penghasilan per kapita yang rendah.');
        }

        $status = $app->status_orang_tua;
        if (in_array($status, [StatusOrangTua::Yatim, StatusOrangTua::YatimPiatu], true) && $app->penghasilan_ayah > 0) {
            $add('yatim_ada_penghasilan_ayah', 'Status yatim tetapi penghasilan ayah terisi.');
        }
        if (in_array($status, [StatusOrangTua::Piatu, StatusOrangTua::YatimPiatu], true) && $app->penghasilan_ibu > 0) {
            $add('piatu_ada_penghasilan_ibu', 'Status piatu tetapi penghasilan ibu terisi.');
        }

        if ($app->pekerjaan_orang_tua === PekerjaanOrangTua::TidakBekerja && $total > 2_000_000) {
            $add('tidak_bekerja_penghasilan', 'Orang tua tercatat tidak bekerja tetapi penghasilan > Rp 2.000.000.');
        }

        // Pegawai tetap pemerintah/BUMN yang skornya tetap tinggi: penghasilan mungkin tidak dilaporkan lengkap.
        $skor ??= $this->evaluate($app)['skor'];
        if ($app->pekerjaan_orang_tua === PekerjaanOrangTua::PnsTniPolri && $skor >= config('bantuan.ambang_rekomendasi')) {
            $add('pekerjaan_formal_skor_tinggi', 'Orang tua PNS/TNI/Polri/BUMN namun skor kemiskinan tinggi — konfirmasi slip gaji.');
        }

        return $flags;
    }

    private function item(string $kriteria, string $nilai, int $poin, int $maks): array
    {
        return compact('kriteria', 'nilai', 'poin', 'maks');
    }

    /** Tier "nilai <= batas" (urutan menaik). */
    private function tierMax(array $tiers, int $value): int
    {
        ksort($tiers);
        foreach ($tiers as $batas => $poin) {
            if ($value <= $batas) {
                return $poin;
            }
        }

        return 0;
    }

    /** Tier "nilai >= minimum" (urutan menurun). */
    private function tierMin(array $tiers, int $value): int
    {
        krsort($tiers);
        foreach ($tiers as $min => $poin) {
            if ($value >= $min) {
                return $poin;
            }
        }

        return 0;
    }
}
