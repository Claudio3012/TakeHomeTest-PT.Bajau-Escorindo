<?php

namespace App\Support;

use App\Enums\PekerjaanOrangTua;
use App\Enums\StatusOrangTua;
use App\Enums\StatusRumah;
use Illuminate\Validation\Rule;

/**
 * Aturan validasi yang dipakai bersama oleh form online, form operator,
 * dan import CSV — supaya semua jalur masuk data punya standar yang sama.
 */
class ApplicationRules
{
    public const STUDENT_FIELDS = ['nisn', 'nama', 'kelas', 'jenis_kelamin', 'tanggal_lahir', 'alamat', 'no_hp'];

    public const DAYA_LISTRIK = [450 => '450 VA', 900 => '900 VA', 1300 => '1.300 VA', 2200 => '≥ 2.200 VA'];

    public static function rules(): array
    {
        return [
            'nisn' => ['required', 'digits:10'],
            'nama' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'string', 'max:20'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'alamat' => ['required', 'string', 'max:255'],
            'no_hp' => ['nullable', 'regex:/^(\+62|0)8[0-9]{7,12}$/'],

            'penghasilan_ayah' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'penghasilan_ibu' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'jumlah_anggota_keluarga' => ['required', 'integer', 'min:1', 'max:30'],
            'pekerjaan_orang_tua' => ['required', Rule::enum(PekerjaanOrangTua::class)],
            'status_orang_tua' => ['required', Rule::enum(StatusOrangTua::class)],
            'status_rumah' => ['required', Rule::enum(StatusRumah::class)],
            'daya_listrik' => ['required', 'integer', Rule::in(array_keys(self::DAYA_LISTRIK))],
            'penerima_program' => ['required', 'boolean'],
            'nomor_sktm' => ['required', 'string', 'max:100'],
        ];
    }

    public static function attributes(): array
    {
        return [
            'nisn' => 'NISN',
            'nama' => 'nama',
            'jenis_kelamin' => 'jenis kelamin',
            'tanggal_lahir' => 'tanggal lahir',
            'no_hp' => 'nomor HP',
            'penghasilan_ayah' => 'penghasilan ayah',
            'penghasilan_ibu' => 'penghasilan ibu',
            'jumlah_anggota_keluarga' => 'jumlah anggota keluarga',
            'pekerjaan_orang_tua' => 'pekerjaan orang tua',
            'status_orang_tua' => 'status orang tua',
            'status_rumah' => 'status rumah',
            'daya_listrik' => 'daya listrik',
            'penerima_program' => 'penerima KIP/PKH/KKS',
            'nomor_sktm' => 'nomor SKTM',
            'file_sktm' => 'file SKTM',
            'file_kk' => 'file Kartu Keluarga',
        ];
    }

    /** Pisahkan input tervalidasi menjadi [dataSiswa, dataPengajuan]. */
    public static function split(array $validated): array
    {
        $student = array_intersect_key($validated, array_flip(self::STUDENT_FIELDS));
        $app = array_diff_key($validated, array_flip(self::STUDENT_FIELDS));

        return [$student, $app];
    }
}
