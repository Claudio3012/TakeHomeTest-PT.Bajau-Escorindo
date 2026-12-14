<?php

namespace App\Services;

use App\Enums\ApplicationStatus as S;
use App\Models\Application;
use App\Models\ApplicationLog;
use App\Models\Student;
use App\Models\User;
use App\Exceptions\WorkflowException;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya tempat perubahan status pengajuan terjadi.
 * Setiap transisi divalidasi dan dicatat di application_logs (audit trail).
 */
class ApplicationWorkflow
{
    public function __construct(private ScoringService $scoring) {}

    /**
     * Membuat pengajuan baru (dari form online, input operator, atau import).
     *
     * @param  array  $studentData  nisn, nama, kelas, jenis_kelamin, tanggal_lahir, alamat, no_hp
     * @param  array  $appData  field Application::DATA_FIELDS (+ file_sktm, file_kk opsional)
     */
    public function submit(array $studentData, array $appData, string $sumber, ?User $user = null): Application
    {
        return DB::transaction(function () use ($studentData, $appData, $sumber, $user) {
            $student = Student::updateOrCreate(['nisn' => $studentData['nisn']], $studentData);

            $periode = config('bantuan.periode_aktif');
            if ($student->applications()->where('periode', $periode)->exists()) {
                throw new WorkflowException("Siswa dengan NISN {$student->nisn} sudah memiliki pengajuan pada periode {$periode}.");
            }

            $app = new Application([...$appData, 'periode' => $periode, 'sumber' => $sumber, 'status' => S::Diajukan]);
            $app->student()->associate($student);
            $this->scoring->apply($app);
            $app->save();

            $this->log($app, $user, 'diajukan', null, S::Diajukan, "Pengajuan dibuat ({$sumber}).");

            return $app;
        });
    }

    /** Perubahan/koreksi data. Skor dihitung ulang. */
    public function updateData(Application $app, array $studentData, array $appData, ?User $user = null): Application
    {
        if (! $app->status->isEditable()) {
            throw new WorkflowException('Data tidak dapat diubah karena pengajuan sudah dinilai.');
        }

        return DB::transaction(function () use ($app, $studentData, $appData, $user) {
            $student = $app->student->fill($studentData);
            $changed = array_keys([...$student->getDirty(), ...$app->fill($appData)->getDirty()]);
            if ($changed === []) {
                return $app;
            }
            $student->save();

            $skorLama = $app->skor;
            $this->scoring->apply($app);

            $dari = $app->status;
            // Data yang diperbaiki kembali ke antrean verifikasi; data yang
            // diubah setelah terverifikasi juga wajib diverifikasi ulang.
            if (in_array($dari, [S::PerluPerbaikan, S::Terverifikasi], true)) {
                $app->status = S::Diajukan;
                $app->dokumen_valid = false;
            }
            $app->save();

            $catatan = 'Field diubah: '.(implode(', ', $changed) ?: '-').". Skor {$skorLama} → {$app->skor}.";
            $this->log($app, $user, 'data_diubah', $dari, $app->status, $catatan);

            return $app;
        });
    }

    /** Operator: dokumen & data sesuai → lanjut ke asesor. */
    public function verify(Application $app, User $user, ?string $catatan = null): void
    {
        $this->expect($app, [S::Diajukan]);

        $this->transition($app, $user, S::Terverifikasi, 'diverifikasi', $catatan, [
            'dokumen_valid' => true,
            'catatan_operator' => $catatan,
            'verified_by' => $user->id,
            'verified_at' => now(),
        ]);
    }

    /** Operator: data/dokumen kurang → dikembalikan ke siswa. */
    public function requestRevision(Application $app, User $user, string $catatan): void
    {
        $this->expect($app, [S::Diajukan, S::Terverifikasi]);
        $this->requireNote($catatan);

        $this->transition($app, $user, S::PerluPerbaikan, 'minta_perbaikan', $catatan, [
            'dokumen_valid' => false,
            'catatan_operator' => $catatan,
        ]);
    }

    /**
     * Asesor: menentukan apakah siswa lanjut ke survei rumah.
     * Jika keputusan berbeda dari saran sistem, alasan wajib diisi.
     */
    public function assess(Application $app, User $user, bool $rekomendasikan, ?string $catatan = null): void
    {
        $this->expect($app, [S::Terverifikasi]);

        if ($rekomendasikan !== $app->disarankanSurvei()) {
            $this->requireNote($catatan, 'Keputusan berbeda dari saran sistem — alasan wajib diisi.');
        }

        $ke = $rekomendasikan ? S::Direkomendasikan : S::TidakDirekomendasikan;
        $this->transition($app, $user, $ke, $rekomendasikan ? 'direkomendasikan' : 'tidak_direkomendasikan', $catatan, [
            'catatan_asesor' => $catatan,
            'assessed_by' => $user->id,
            'assessed_at' => now(),
        ]);
    }

    /** Asesor: input hasil survei rumah → keputusan akhir. */
    public function recordSurvey(Application $app, User $user, bool $layak, string $tanggal, string $catatan): void
    {
        $this->expect($app, [S::Direkomendasikan]);
        $this->requireNote($catatan);

        $this->transition($app, $user, $layak ? S::Layak : S::TidakLayak, 'hasil_survei', $catatan, [
            'catatan_survei' => $catatan,
            'tanggal_survei' => $tanggal,
            'decided_by' => $user->id,
            'decided_at' => now(),
        ]);
    }

    private function transition(Application $app, ?User $user, S $ke, string $aksi, ?string $catatan, array $attrs): void
    {
        DB::transaction(function () use ($app, $user, $ke, $aksi, $catatan, $attrs) {
            $dari = $app->status;
            $app->forceFill([...$attrs, 'status' => $ke])->save();
            $this->log($app, $user, $aksi, $dari, $ke, $catatan);
        });
    }

    private function expect(Application $app, array $allowed): void
    {
        if (! in_array($app->status, $allowed, true)) {
            throw new WorkflowException("Aksi tidak dapat dilakukan pada status \"{$app->status->label()}\".");
        }
    }

    private function requireNote(?string $catatan, string $msg = 'Catatan wajib diisi.'): void
    {
        if (blank($catatan)) {
            throw new WorkflowException($msg);
        }
    }

    private function log(Application $app, ?User $user, string $aksi, ?S $dari, ?S $ke, ?string $catatan): void
    {
        ApplicationLog::create([
            'application_id' => $app->id,
            'user_id' => $user?->id,
            'aksi' => $aksi,
            'status_dari' => $dari,
            'status_ke' => $ke,
            'catatan' => $catatan,
        ]);
    }
}
