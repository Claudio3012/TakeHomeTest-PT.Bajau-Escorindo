<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CsvImportTest extends TestCase
{
    use RefreshDatabase;

    private function csv(string $content): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('data.csv', $content);
    }

    private string $header = 'nisn;nama;kelas;jenis_kelamin;tanggal_lahir;alamat;no_hp;penghasilan_ayah;penghasilan_ibu;jumlah_anggota_keluarga;pekerjaan_orang_tua;status_orang_tua;status_rumah;daya_listrik;penerima_program;nomor_sktm';

    public function test_import_menyimpan_baris_valid_dan_melaporkan_baris_gagal(): void
    {
        $csv = "\xEF\xBB\xBF".$this->header."\n"
            ."0011111111;Andi;X-1;L;15/03/2010;Jl. A;081234567890;Rp 1.500.000;0;5;Buruh Harian;lengkap;sewa;900;ya;474/1\n"
            ."0022222222;Bela;X-2;Perempuan;;Jl. B;;3000000;1000000;4;karyawan_swasta;lengkap;milik_sendiri;1300;tidak;474/2\n"
            ."123;Cici;X-3;P;;Jl. C;;abc;0;0;astronot;lengkap;sewa;900;ya;474/3\n"
            ."0011111111;Andi Lagi;X-1;L;;Jl. A;;0;0;3;buruh_harian;lengkap;sewa;450;ya;474/4\n";

        $this->actingAs(User::factory()->create())
            ->post(route('import.store'), ['file' => $this->csv($csv)])
            ->assertRedirect(route('import.create'));

        $result = session('import_result');
        $this->assertSame(4, $result['total']);
        $this->assertSame(2, $result['berhasil']);
        $this->assertSame(2, $result['gagal']);
        $this->assertSame([4, 5], array_column($result['errors'], 'baris'));
        $this->assertStringContainsString('duplikat', implode(' ', $result['errors'][1]['pesan']));

        $andi = Application::whereHas('student', fn ($q) => $q->where('nisn', '0011111111'))->firstOrFail();
        $this->assertSame(1_500_000, $andi->penghasilan_ayah);
        $this->assertSame('buruh_harian', $andi->pekerjaan_orang_tua->value);
        $this->assertSame('import', $andi->sumber);
        $this->assertSame('2010-03-15', $andi->student->tanggal_lahir->toDateString());
    }

    public function test_mode_validasi_saja_tidak_menyimpan(): void
    {
        $csv = $this->header."\n0011111111;Andi;X-1;L;;Jl. A;;1500000;0;5;buruh_harian;lengkap;sewa;900;ya;474/1\n";

        $this->actingAs(User::factory()->create())
            ->post(route('import.store'), ['file' => $this->csv($csv), 'dry_run' => '1']);

        $this->assertSame(1, session('import_result')['berhasil']);
        $this->assertDatabaseCount('applications', 0);
    }

    public function test_file_tanpa_kolom_wajib_ditolak(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('import.store'), ['file' => $this->csv("nisn,nama\n0011111111,Andi\n")])
            ->assertSessionHas('error');
    }

    public function test_file_contoh_di_repository_dapat_diimport(): void
    {
        $path = base_path('sample-data/import-pengajuan-contoh.csv');
        $this->assertFileExists($path);

        $this->actingAs(User::factory()->create())
            ->post(route('import.store'), ['file' => new UploadedFile($path, 'contoh.csv', 'text/csv', null, true)]);

        $result = session('import_result');
        $this->assertGreaterThan(0, $result['berhasil']);
        $this->assertGreaterThan(0, $result['gagal'], 'File contoh sengaja berisi beberapa baris bermasalah.');
    }
}
