<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->string('periode', 9);
            $table->string('kode', 12)->unique();          // kode registrasi untuk cek status
            $table->string('sumber', 10)->default('online'); // online | operator | import

            // Data sosial-ekonomi
            $table->unsignedBigInteger('penghasilan_ayah')->default(0);
            $table->unsignedBigInteger('penghasilan_ibu')->default(0);
            $table->unsignedTinyInteger('jumlah_anggota_keluarga');
            $table->string('pekerjaan_orang_tua', 30);
            $table->string('status_orang_tua', 20);
            $table->string('status_rumah', 20);
            $table->unsignedSmallInteger('daya_listrik');
            $table->boolean('penerima_program')->default(false); // KIP/PKH/KKS

            // Dokumen (disimulasikan)
            $table->string('nomor_sktm', 100);
            $table->string('file_sktm')->nullable();
            $table->string('file_kk')->nullable();
            $table->boolean('dokumen_valid')->default(false);

            // Hasil penilaian otomatis
            $table->unsignedTinyInteger('skor')->default(0);
            $table->string('kategori', 20)->nullable();
            $table->json('rincian_skor')->nullable();
            $table->json('flags')->nullable();

            // Alur kerja
            $table->string('status', 30)->default('diajukan');
            $table->text('catatan_operator')->nullable();
            $table->text('catatan_asesor')->nullable();
            $table->text('catatan_survei')->nullable();
            $table->date('tanggal_survei')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'periode']); // satu pengajuan per siswa per periode
            $table->index(['periode', 'status']);
            $table->index('skor');
        });

        Schema::create('application_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('aksi', 40);
            $table->string('status_dari', 30)->nullable();
            $table->string('status_ke', 30)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_logs');
        Schema::dropIfExists('applications');
    }
};
