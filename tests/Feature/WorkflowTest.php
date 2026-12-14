<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus as S;
use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function formData(array $override = []): array
    {
        return array_merge([
            'nisn' => '0012345678',
            'nama' => 'Ani Lestari',
            'kelas' => 'X-1',
            'jenis_kelamin' => 'P',
            'alamat' => 'Jl. Kenanga 1, Kelapa Dua',
            'penghasilan_ayah' => '1.200.000',
            'penghasilan_ibu' => '0',
            'jumlah_anggota_keluarga' => 5,
            'pekerjaan_orang_tua' => 'buruh_harian',
            'status_orang_tua' => 'lengkap',
            'status_rumah' => 'sewa',
            'daya_listrik' => 450,
            'penerima_program' => '1',
            'nomor_sktm' => '474/1/KEL/2026',
        ], $override);
    }

    public function test_siswa_dapat_mengajukan_online_dan_cek_status(): void
    {
        Storage::fake('local');

        $res = $this->post(route('public.store'), $this->formData([
            'file_sktm' => UploadedFile::fake()->create('sktm.pdf', 100, 'application/pdf'),
            'file_kk' => UploadedFile::fake()->image('kk.jpg'),
        ]));

        $app = Application::firstOrFail();
        $res->assertRedirect(route('public.status.show', $app->kode));
        $this->assertSame(1_200_000, $app->penghasilan_ayah); // format "1.200.000" dibersihkan
        $this->assertSame(S::Diajukan, $app->status);
        $this->assertGreaterThan(0, $app->skor);
        Storage::disk('local')->assertExists($app->file_sktm);

        // Sesi lain harus mencocokkan NISN + kode dulu
        $this->flushSession();
        $this->get(route('public.status.show', $app->kode))->assertForbidden();
        $this->post(route('public.status.check'), ['nisn' => '0012345678', 'kode' => $app->kode])
            ->assertRedirect(route('public.status.show', $app->kode));
        $this->get(route('public.status.show', $app->kode))->assertOk()->assertSee('Ani Lestari');
    }

    public function test_pengajuan_online_wajib_dokumen_dan_nisn_valid(): void
    {
        $this->post(route('public.store'), $this->formData(['nisn' => '123']))
            ->assertSessionHasErrors(['nisn', 'file_sktm', 'file_kk']);
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_satu_siswa_hanya_satu_pengajuan_per_periode(): void
    {
        $op = User::factory()->create();
        $this->actingAs($op)->post(route('applications.store'), $this->formData())->assertRedirect();
        $this->actingAs($op)->post(route('applications.store'), $this->formData())->assertSessionHas('error');
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_alur_lengkap_operator_asesor_survei(): void
    {
        $op = User::factory()->create();
        $as = User::factory()->asesor()->create();
        $this->actingAs($op)->post(route('applications.store'), $this->formData());
        $app = Application::firstOrFail();
        $this->assertTrue($app->disarankanSurvei());

        // Asesor belum boleh menilai sebelum verifikasi
        $this->actingAs($as)->post(route('applications.assess', $app), ['keputusan' => 'rekomendasi'])->assertSessionHas('error');

        $this->actingAs($op)->post(route('applications.verify', $app), ['keputusan' => 'valid']);
        $this->assertSame(S::Terverifikasi, $app->fresh()->status);

        $this->actingAs($as)->post(route('applications.assess', $app), ['keputusan' => 'rekomendasi']);
        $this->assertSame(S::Direkomendasikan, $app->fresh()->status);

        $this->actingAs($as)->post(route('applications.survey', $app), [
            'hasil' => 'layak', 'tanggal_survei' => now()->toDateString(), 'catatan' => 'Sesuai.',
        ]);
        $app->refresh();
        $this->assertSame(S::Layak, $app->status);
        $this->assertSame($as->id, $app->decided_by);
        $this->assertSame(4, $app->logs()->count()); // diajukan, verifikasi, rekomendasi, survei
    }

    public function test_asesor_wajib_alasan_jika_menyimpang_dari_saran_sistem(): void
    {
        $op = User::factory()->create();
        $as = User::factory()->asesor()->create();
        $this->actingAs($op)->post(route('applications.store'), $this->formData());
        $app = Application::firstOrFail();
        $this->actingAs($op)->post(route('applications.verify', $app), ['keputusan' => 'valid']);

        // Sistem menyarankan survei, asesor menolak tanpa alasan -> ditolak
        $this->actingAs($as)->post(route('applications.assess', $app), ['keputusan' => 'tolak'])->assertSessionHas('error');
        $this->assertSame(S::Terverifikasi, $app->fresh()->status);

        $this->actingAs($as)->post(route('applications.assess', $app), ['keputusan' => 'tolak', 'catatan' => 'Sudah menerima beasiswa lain.']);
        $this->assertSame(S::TidakDirekomendasikan, $app->fresh()->status);
    }

    public function test_perbaikan_data_oleh_siswa_kembali_ke_antrean_verifikasi(): void
    {
        $op = User::factory()->create();
        $this->actingAs($op)->post(route('applications.store'), $this->formData());
        $app = Application::firstOrFail();
        $this->post(route('applications.verify', $app), ['keputusan' => 'perbaikan'])->assertSessionHas('error'); // catatan wajib
        $this->post(route('applications.verify', $app), ['keputusan' => 'perbaikan', 'catatan' => 'KK tidak terbaca']);
        $this->assertSame(S::PerluPerbaikan, $app->fresh()->status);

        auth()->logout();
        $this->post(route('public.status.check'), ['nisn' => '0012345678', 'kode' => $app->kode]);
        $this->put(route('public.update', $app->kode), $this->formData(['jumlah_anggota_keluarga' => 7]))
            ->assertRedirect(route('public.status.show', $app->kode));

        $app->refresh();
        $this->assertSame(S::Diajukan, $app->status);
        $this->assertSame(7, $app->jumlah_anggota_keluarga);
    }

    public function test_hak_akses_per_peran(): void
    {
        $op = User::factory()->create();
        $as = User::factory()->asesor()->create();
        $this->actingAs($op)->post(route('applications.store'), $this->formData());
        $app = Application::firstOrFail();

        $this->actingAs($as)->get(route('import.create'))->assertForbidden();
        $this->actingAs($as)->post(route('applications.verify', $app), ['keputusan' => 'valid'])->assertForbidden();
        $this->actingAs($op)->post(route('applications.assess', $app), ['keputusan' => 'rekomendasi'])->assertForbidden();

        auth()->logout();
        $this->get(route('applications.index'))->assertRedirect('/login');
    }

    public function test_halaman_petugas_dapat_dibuka(): void
    {
        $op = User::factory()->create();
        $this->actingAs($op)->post(route('applications.store'), $this->formData());
        $app = Application::firstOrFail();

        $this->get(route('dashboard'))->assertOk();
        $this->get(route('applications.index', ['q' => 'Ani']))->assertOk()->assertSee('Ani Lestari');
        $this->get(route('applications.show', $app))->assertOk()->assertSee('Verifikasi dokumen');
        $this->get(route('applications.edit', $app))->assertOk();
        $this->get(route('applications.export'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
