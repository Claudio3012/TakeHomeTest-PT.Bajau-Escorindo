<?php

namespace Tests\Unit;

use App\Enums\KategoriPrioritas;
use App\Models\Application;
use App\Services\ScoringService;
use Tests\TestCase;

class ScoringServiceTest extends TestCase
{
    private function make(array $attrs = []): Application
    {
        return new Application(array_merge([
            'penghasilan_ayah' => 0,
            'penghasilan_ibu' => 0,
            'jumlah_anggota_keluarga' => 4,
            'pekerjaan_orang_tua' => 'buruh_harian',
            'status_orang_tua' => 'lengkap',
            'status_rumah' => 'sewa',
            'daya_listrik' => 900,
            'penerima_program' => false,
            'nomor_sktm' => 'X',
        ], $attrs));
    }

    public function test_keluarga_paling_rentan_mendapat_skor_maksimal(): void
    {
        $hasil = app(ScoringService::class)->evaluate($this->make([
            'jumlah_anggota_keluarga' => 7,
            'pekerjaan_orang_tua' => 'tidak_bekerja',
            'status_orang_tua' => 'yatim_piatu',
            'status_rumah' => 'menumpang',
            'daya_listrik' => 450,
            'penerima_program' => true,
        ]));

        $this->assertSame(100, $hasil['skor']);
        $this->assertSame(KategoriPrioritas::SangatPrioritas, $hasil['kategori']);
        $this->assertSame([], $hasil['flags']);
    }

    public function test_keluarga_mampu_mendapat_skor_rendah(): void
    {
        $hasil = app(ScoringService::class)->evaluate($this->make([
            'penghasilan_ayah' => 9_000_000,
            'penghasilan_ibu' => 4_000_000,
            'jumlah_anggota_keluarga' => 3,
            'pekerjaan_orang_tua' => 'pns_tni_polri',
            'status_rumah' => 'milik_sendiri',
            'daya_listrik' => 2200,
        ]));

        // per kapita 4,33 jt => 0; anggota 3 => 2; lengkap 0; pns 0; milik 2; 2200 => 0; program 0
        $this->assertSame(4, $hasil['skor']);
        $this->assertSame(KategoriPrioritas::TidakPrioritas, $hasil['kategori']);
    }

    public function test_penghasilan_per_kapita_memakai_batas_tier_inklusif(): void
    {
        $svc = app(ScoringService::class);
        // 2.000.000 / 4 = 500.000 => tepat di batas tier tertinggi (35)
        $tepat = $svc->evaluate($this->make(['penghasilan_ayah' => 2_000_000]))['rincian'][0]['poin'];
        // 2.000.004 / 4 = 500.001 => tier berikutnya (30)
        $lewat = $svc->evaluate($this->make(['penghasilan_ayah' => 2_000_004]))['rincian'][0]['poin'];

        $this->assertSame(35, $tepat);
        $this->assertSame(30, $lewat);
    }

    public function test_total_bobot_maksimum_adalah_100(): void
    {
        $rincian = app(ScoringService::class)->evaluate($this->make())['rincian'];
        $this->assertSame(100, array_sum(array_column($rincian, 'maks')));
    }

    public function test_data_tidak_konsisten_menghasilkan_flag(): void
    {
        $flags = app(ScoringService::class)->evaluate($this->make([
            'status_orang_tua' => 'yatim',
            'penghasilan_ayah' => 1_500_000,
            'daya_listrik' => 2200,
        ]))['flags'];

        $kode = array_column($flags, 'kode');
        $this->assertContains('yatim_ada_penghasilan_ayah', $kode);
        $this->assertContains('listrik_tidak_sesuai', $kode);
    }

    public function test_flag_mencegah_saran_survei_walau_skor_tinggi(): void
    {
        $app = app(ScoringService::class)->apply($this->make([
            'status_orang_tua' => 'yatim',
            'penghasilan_ayah' => 500_000,
            'jumlah_anggota_keluarga' => 7,
            'status_rumah' => 'menumpang',
            'daya_listrik' => 450,
            'penerima_program' => true,
        ]));

        $this->assertGreaterThanOrEqual(config('bantuan.ambang_rekomendasi'), $app->skor);
        $this->assertNotEmpty($app->flags);
        $this->assertFalse($app->disarankanSurvei());
    }

    public function test_bobot_mengikuti_konfigurasi(): void
    {
        config(['bantuan.bobot.daya_listrik.nilai.900' => 0]);
        $poin = app(ScoringService::class)->evaluate($this->make())['rincian'][5]['poin'];
        $this->assertSame(0, $poin);
    }
}
