<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\KategoriPrioritas;
use App\Enums\PekerjaanOrangTua;
use App\Enums\StatusOrangTua;
use App\Enums\StatusRumah;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Application extends Model
{
    use HasFactory;

    /** Field data sosial-ekonomi yang memengaruhi skor. */
    public const DATA_FIELDS = [
        'penghasilan_ayah', 'penghasilan_ibu', 'jumlah_anggota_keluarga', 'pekerjaan_orang_tua',
        'status_orang_tua', 'status_rumah', 'daya_listrik', 'penerima_program', 'nomor_sktm',
    ];

    protected $fillable = [
        'student_id', 'periode', 'kode', 'sumber',
        ...self::DATA_FIELDS,
        'file_sktm', 'file_kk', 'dokumen_valid',
        'skor', 'kategori', 'rincian_skor', 'flags',
        'status', 'catatan_operator', 'catatan_asesor', 'catatan_survei', 'tanggal_survei',
        'verified_by', 'verified_at', 'assessed_by', 'assessed_at', 'decided_by', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'penghasilan_ayah' => 'integer',
            'penghasilan_ibu' => 'integer',
            'jumlah_anggota_keluarga' => 'integer',
            'daya_listrik' => 'integer',
            'penerima_program' => 'boolean',
            'dokumen_valid' => 'boolean',
            'skor' => 'integer',
            'pekerjaan_orang_tua' => PekerjaanOrangTua::class,
            'status_orang_tua' => StatusOrangTua::class,
            'status_rumah' => StatusRumah::class,
            'kategori' => KategoriPrioritas::class,
            'status' => ApplicationStatus::class,
            'rincian_skor' => 'array',
            'flags' => 'array',
            'tanggal_survei' => 'date',
            'verified_at' => 'datetime',
            'assessed_at' => 'datetime',
            'decided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Application $app) {
            $app->kode ??= static::generateKode();
            $app->periode ??= config('bantuan.periode_aktif');
        });
    }

    public static function generateKode(): string
    {
        do {
            $kode = 'BP-'.Str::upper(Str::random(6));
        } while (static::where('kode', $kode)->exists());

        return $kode;
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ApplicationLog::class)->latest('id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function totalPenghasilan(): int
    {
        return $this->penghasilan_ayah + $this->penghasilan_ibu;
    }

    public function penghasilanPerKapita(): int
    {
        return intdiv($this->totalPenghasilan(), max(1, $this->jumlah_anggota_keluarga));
    }

    /** Apakah sistem menyarankan lanjut survei (skor cukup & tanpa red flag). */
    public function disarankanSurvei(): bool
    {
        return $this->skor >= config('bantuan.ambang_rekomendasi') && empty($this->flags);
    }

    public function scopePeriode(Builder $q, ?string $periode = null): Builder
    {
        return $q->where('periode', $periode ?? config('bantuan.periode_aktif'));
    }
}
