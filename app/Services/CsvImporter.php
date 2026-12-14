<?php

namespace App\Services;

use App\Enums\PekerjaanOrangTua;
use App\Enums\StatusOrangTua;
use App\Enums\StatusRumah;
use App\Models\Student;
use App\Models\User;
use App\Support\ApplicationRules;
use App\Exceptions\WorkflowException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Import data pengajuan dari CSV (hasil ekspor Excel yang selama ini dipakai operator).
 *
 * - Mendukung pemisah koma maupun titik koma (default Excel locale Indonesia).
 * - Setiap baris divalidasi dengan aturan yang sama seperti form online.
 * - Baris yang gagal dilaporkan beserta alasannya; baris valid tetap masuk.
 * - Mode "validasi saja" (dry run) untuk mengecek file tanpa menyimpan.
 */
class CsvImporter
{
    public const COLUMNS = [
        'nisn', 'nama', 'kelas', 'jenis_kelamin', 'tanggal_lahir', 'alamat', 'no_hp',
        'penghasilan_ayah', 'penghasilan_ibu', 'jumlah_anggota_keluarga', 'pekerjaan_orang_tua',
        'status_orang_tua', 'status_rumah', 'daya_listrik', 'penerima_program', 'nomor_sktm',
    ];

    public function __construct(private ApplicationWorkflow $workflow) {}

    /**
     * @return array{total:int, berhasil:int, gagal:int, errors:array<int,array{baris:int,nisn:?string,pesan:array}>, dry_run:bool}
     */
    public function import(string $path, ?User $user, bool $dryRun = false): array
    {
        $handle = fopen($path, 'r');
        $first = fgets($handle);
        if ($first === false) {
            throw new WorkflowException('File kosong.');
        }
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first); // buang BOM
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        $header = array_map(fn ($h) => Str::snake(trim(strtolower($h))), str_getcsv(trim($first), $delimiter));
        $missing = array_diff(self::COLUMNS, $header);
        if ($missing) {
            fclose($handle);
            throw new WorkflowException('Kolom wajib tidak ditemukan: '.implode(', ', $missing).'. Gunakan template CSV yang disediakan.');
        }

        $result = ['total' => 0, 'berhasil' => 0, 'gagal' => 0, 'errors' => [], 'dry_run' => $dryRun];
        $seen = [];
        $baris = 1;
        $periode = config('bantuan.periode_aktif');

        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $baris++;
            if ($row === [null] || trim(implode('', $row)) === '') {
                continue; // baris kosong
            }
            $result['total']++;

            $data = $this->normalize(array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), '')));
            $nisn = $data['nisn'] ?: null;

            $v = Validator::make($data, ApplicationRules::rules(), [], ApplicationRules::attributes());
            $errors = $v->fails() ? $v->errors()->all() : [];

            if ($nisn && isset($seen[$nisn])) {
                $errors[] = "NISN duplikat di dalam file (sama dengan baris {$seen[$nisn]}).";
            } elseif ($nisn && ! $errors && Student::where('nisn', $nisn)->whereHas('applications', fn ($q) => $q->where('periode', $periode))->exists()) {
                $errors[] = "NISN {$nisn} sudah memiliki pengajuan periode {$periode}.";
            }
            if ($nisn) {
                $seen[$nisn] ??= $baris;
            }

            if (! $errors && ! $dryRun) {
                try {
                    [$student, $app] = ApplicationRules::split($v->validated());
                    $this->workflow->submit($student, $app, 'import', $user);
                } catch (WorkflowException $e) {
                    $errors[] = $e->getMessage();
                }
            }

            if ($errors) {
                $result['gagal']++;
                $result['errors'][] = ['baris' => $baris, 'nisn' => $nisn, 'pesan' => $errors];
            } else {
                $result['berhasil']++;
            }
        }
        fclose($handle);

        return $result;
    }

    /** Bersihkan format yang umum muncul dari Excel. */
    private function normalize(array $d): array
    {
        $d = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $d);

        foreach (['penghasilan_ayah', 'penghasilan_ibu', 'daya_listrik', 'jumlah_anggota_keluarga'] as $f) {
            $d[$f] = preg_replace('/\D/', '', (string) $d[$f]); // "Rp 1.500.000" -> 1500000
        }
        $d['nisn'] = preg_replace('/\D/', '', (string) $d['nisn']);
        $d['jenis_kelamin'] = strtoupper(substr($d['jenis_kelamin'], 0, 1));
        if ((int) $d['daya_listrik'] > 2200) {
            $d['daya_listrik'] = '2200'; // kategori ≥ 2.200 VA
        }

        $bool = strtolower($d['penerima_program']);
        $d['penerima_program'] = match (true) {
            in_array($bool, ['ya', 'y', 'yes', '1', 'true'], true) => true,
            in_array($bool, ['tidak', 't', 'no', 'n', '0', 'false', ''], true) => false,
            default => $d['penerima_program'],
        };

        $d['pekerjaan_orang_tua'] = $this->enumValue(PekerjaanOrangTua::class, $d['pekerjaan_orang_tua']);
        $d['status_orang_tua'] = $this->enumValue(StatusOrangTua::class, $d['status_orang_tua']);
        $d['status_rumah'] = $this->enumValue(StatusRumah::class, $d['status_rumah']);

        if ($d['tanggal_lahir'] !== '' && preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $d['tanggal_lahir'], $m)) {
            $d['tanggal_lahir'] = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]); // dd/mm/yyyy
        }
        foreach (['tanggal_lahir', 'no_hp'] as $f) {
            $d[$f] = $d[$f] === '' ? null : $d[$f];
        }

        return $d;
    }

    /** Terima value enum ("buruh_harian") maupun label/teks bebas ("Buruh Harian"). */
    private function enumValue(string $enum, string $raw): string
    {
        $key = Str::snake(strtolower(trim($raw)));
        foreach ($enum::cases() as $case) {
            if ($case->value === $key || Str::snake(strtolower($case->label())) === $key) {
                return $case->value;
            }
        }

        return $raw;
    }
}
