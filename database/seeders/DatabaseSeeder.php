<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Application;
use App\Models\Student;
use App\Models\User;
use App\Services\ApplicationWorkflow;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data demo: 1.200 siswa sintetis dengan status yang tersebar di seluruh
 * tahapan alur kerja, sehingga setiap layar punya isi saat didemonstrasikan.
 * Semua perubahan status melalui ApplicationWorkflow (sama seperti di aplikasi).
 */
class DatabaseSeeder extends Seeder
{
    public const JUMLAH_SISWA = 1200;

    public function run(ApplicationWorkflow $workflow): void
    {
        fake()->seed(2026); // hasil seeding selalu sama (reproducible)

        $operator = User::create(['name' => 'Siti Rahma', 'email' => 'operator@sekolah.test', 'password' => 'password', 'role' => Role::Operator]);
        $asesor = User::create(['name' => 'Budi Hartono', 'email' => 'asesor@sekolah.test', 'password' => 'password', 'role' => Role::Asesor]);

        // Dokumen tiruan untuk pengajuan online (simulasi unggahan).
        Storage::disk('local')->put('dokumen/contoh-sktm.pdf', $this->dummyPdf('SURAT KETERANGAN TIDAK MAMPU (CONTOH)'));
        Storage::disk('local')->put('dokumen/contoh-kk.pdf', $this->dummyPdf('KARTU KELUARGA (CONTOH)'));

        DB::transaction(function () use ($workflow, $operator, $asesor) {
            $apps = [];
            for ($i = 0; $i < self::JUMLAH_SISWA; $i++) {
                $student = Student::factory()->make()->only(['nisn', 'nama', 'kelas', 'jenis_kelamin', 'tanggal_lahir', 'alamat', 'no_hp']);
                $profil = fake()->randomElement([...array_fill(0, 35, 'miskin'), ...array_fill(0, 35, 'rentan'), ...array_fill(0, 30, 'mampu')]);
                $data = ApplicationFactory::economicData($profil);

                // ±5% data sengaja tidak konsisten agar fitur red flag terlihat.
                if (fake()->boolean(5)) {
                    $data = $this->injectAnomaly($data);
                }

                $sumber = fake()->randomElement([...array_fill(0, 6, 'online'), ...array_fill(0, 3, 'import'), 'operator']);
                if ($sumber === 'online') {
                    $data['file_sktm'] = 'dokumen/contoh-sktm.pdf';
                    $data['file_kk'] = 'dokumen/contoh-kk.pdf';
                }

                $apps[] = $workflow->submit($student, $data, $sumber, $sumber === 'online' ? null : $operator);
            }

            $this->simulateProgress($apps, $workflow, $operator, $asesor);
        });

        $this->command?->info('Seeder selesai: '.Application::count().' pengajuan. Login: operator@sekolah.test / asesor@sekolah.test (password: password)');
    }

    /** Majukan sebagian pengajuan ke tahap-tahap berikutnya. */
    private function simulateProgress(array $apps, ApplicationWorkflow $wf, User $operator, User $asesor): void
    {
        foreach ($apps as $app) {
            $r = fake()->numberBetween(1, 100);

            if ($r <= 25) {
                continue; // tetap menunggu verifikasi
            }
            if ($r <= 30) {
                $wf->requestRevision($app, $operator, fake()->randomElement([
                    'Foto SKTM buram, mohon unggah ulang.',
                    'Jumlah anggota keluarga tidak sesuai KK.',
                    'SKTM sudah kedaluwarsa (lebih dari 6 bulan).',
                ]));
                continue;
            }

            $wf->verify($app, $operator);
            if ($r <= 50) {
                continue; // menunggu penilaian asesor
            }

            $saran = $app->disarankanSurvei();
            $override = fake()->boolean(6);
            $rekomendasi = $override ? ! $saran : $saran;
            $catatan = $override
                ? ($rekomendasi ? 'Red flag sudah dikonfirmasi ke wali kelas; kondisi riil sesuai.' : 'Info wali kelas: kondisi ekonomi sudah membaik.')
                : null;
            $wf->assess($app, $asesor, $rekomendasi, $catatan);

            if ($rekomendasi && fake()->boolean(55)) {
                $layak = fake()->boolean(82);
                $wf->recordSurvey($app, $asesor, $layak, now()->subDays(fake()->numberBetween(0, 10))->toDateString(),
                    $layak ? 'Kondisi rumah sesuai data, kebutuhan bantuan terkonfirmasi.' : 'Kondisi rumah dan aset tidak sesuai dengan data pengajuan.');
            }
        }
    }

    private function injectAnomaly(array $d): array
    {
        return match (fake()->numberBetween(1, 3)) {
            1 => [...$d, 'daya_listrik' => 2200, 'penghasilan_ayah' => 1_000_000, 'penghasilan_ibu' => 0, 'jumlah_anggota_keluarga' => 5],
            2 => [...$d, 'status_orang_tua' => 'yatim', 'penghasilan_ayah' => 2_500_000],
            default => [...$d, 'pekerjaan_orang_tua' => 'tidak_bekerja', 'penghasilan_ayah' => 3_500_000],
        };
    }

    private function dummyPdf(string $text): string
    {
        $stream = "BT /F1 18 Tf 72 720 Td ({$text}) Tj 0 -30 Td /F1 12 Tf (Dokumen simulasi - data sintetis untuk demo.) Tj ET";
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $i => $o) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$o}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objs) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }

        return $pdf.'trailer << /Size '.(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
    }
}
