@extends('layouts.app')
@section('title', $application->kode)
@section('content')
@php
    use App\Enums\ApplicationStatus as S;
    use App\Support\Format;
    use App\Support\ApplicationRules;
    $a = $application;
    $role = auth()->user()->role->value;
    $saran = $a->disarankanSurvei();
@endphp

<div class="page-head">
    <div>
        <a href="{{ route('applications.index') }}" class="small">← Daftar pengajuan</a>
        <h1>{{ $a->student->nama }}</h1>
        <span class="muted">{{ $a->kode }} · NISN {{ $a->student->nisn }} · {{ $a->student->kelas }} · via {{ $a->sumber }}</span>
    </div>
    <div>
        @include('partials.badge', ['enum' => $a->status])
        @if ($role === 'operator' && $a->status->isEditable())
            <a href="{{ route('applications.edit', $a) }}" class="btn sm">Ubah data</a>
        @endif
    </div>
</div>

<div class="cols">
    <div>
        @if (!empty($a->flags))
            <div class="alert warn">
                <strong>⚠ Perlu dicek manual ({{ count($a->flags) }})</strong>
                <ul>@foreach ($a->flags as $f)<li>{{ $f['pesan'] }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card">
            <h2>Data siswa</h2>
            <dl class="kv">
                <dt>Jenis kelamin</dt><dd>{{ $a->student->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
                <dt>Tanggal lahir</dt><dd>{{ $a->student->tanggal_lahir?->translatedFormat('d F Y') ?? '-' }}</dd>
                <dt>Alamat</dt><dd>{{ $a->student->alamat }}</dd>
                <dt>No. HP</dt><dd>{{ $a->student->no_hp ?? '-' }}</dd>
            </dl>
        </div>

        <div class="card">
            <h2>Kondisi ekonomi</h2>
            <dl class="kv">
                <dt>Penghasilan ayah</dt><dd>{{ Format::rupiah($a->penghasilan_ayah) }}</dd>
                <dt>Penghasilan ibu</dt><dd>{{ Format::rupiah($a->penghasilan_ibu) }}</dd>
                <dt>Total / bulan</dt><dd><strong>{{ Format::rupiah($a->totalPenghasilan()) }}</strong></dd>
                <dt>Anggota keluarga</dt><dd>{{ $a->jumlah_anggota_keluarga }} orang</dd>
                <dt>Per kapita</dt><dd><strong>{{ Format::rupiah($a->penghasilanPerKapita()) }}</strong> / orang / bulan</dd>
                <dt>Pekerjaan</dt><dd>{{ $a->pekerjaan_orang_tua->label() }}</dd>
                <dt>Status orang tua</dt><dd>{{ $a->status_orang_tua->label() }}</dd>
                <dt>Tempat tinggal</dt><dd>{{ $a->status_rumah->label() }}</dd>
                <dt>Daya listrik</dt><dd>{{ ApplicationRules::DAYA_LISTRIK[$a->daya_listrik] ?? $a->daya_listrik }}</dd>
                <dt>KIP / PKH / KKS</dt><dd>{{ $a->penerima_program ? 'Ya' : 'Tidak' }}</dd>
            </dl>
        </div>

        <div class="card">
            <h2>Dokumen</h2>
            <dl class="kv">
                <dt>Nomor SKTM</dt><dd>{{ $a->nomor_sktm }}</dd>
                <dt>File SKTM</dt><dd>@if($a->file_sktm)<a href="{{ route('applications.document', [$a, 'sktm']) }}" target="_blank">Lihat file</a>@else<span class="muted">Tidak diunggah (cek dokumen fisik)</span>@endif</dd>
                <dt>File Kartu Keluarga</dt><dd>@if($a->file_kk)<a href="{{ route('applications.document', [$a, 'kk']) }}" target="_blank">Lihat file</a>@else<span class="muted">Tidak diunggah (cek dokumen fisik)</span>@endif</dd>
                <dt>Status dokumen</dt><dd>{!! $a->dokumen_valid ? '<span class="badge green">Valid</span>' : '<span class="badge gray">Belum diverifikasi</span>' !!}</dd>
            </dl>
        </div>

        <div class="card">
            <h2>Riwayat</h2>
            <ul class="timeline">
                @foreach ($a->logs as $log)
                    <li>
                        <strong>{{ str_replace('_', ' ', ucfirst($log->aksi)) }}</strong>
                        @if ($log->status_ke) → @include('partials.badge', ['enum' => $log->status_ke]) @endif
                        <div class="muted small">{{ $log->created_at->translatedFormat('d M Y H:i') }} · {{ $log->user?->name ?? 'Siswa / sistem' }}</div>
                        @if ($log->catatan)<div class="small">{{ $log->catatan }}</div>@endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div>
        <div class="card">
            <h2>Skor penilaian awal</h2>
            <div class="score" style="margin-bottom:14px">
                <div class="big">{{ $a->skor }}</div>
                <div>
                    <div class="muted small">dari 100</div>
                    @include('partials.badge', ['enum' => $a->kategori])
                </div>
            </div>
            @foreach ($a->rincian_skor ?? [] as $r)
                <div class="score-row">
                    <div class="k">{{ $r['kriteria'] }}<div class="muted">{{ $r['nilai'] }}</div></div>
                    <div class="v"><strong>{{ $r['poin'] }}</strong>/{{ $r['maks'] }}</div>
                    <div class="bar" style="grid-column: span 2"><span style="width: {{ $r['maks'] ? $r['poin'] / $r['maks'] * 100 : 0 }}%"></span></div>
                </div>
            @endforeach
            <div @class(['alert', 'small', $saran ? 'success' : 'info']) style="margin:12px 0 0">
                <strong>Saran sistem:</strong>
                @if ($saran)
                    lanjutkan ke survei rumah (skor ≥ {{ config('bantuan.ambang_rekomendasi') }}, tanpa red flag).
                @elseif (!empty($a->flags))
                    periksa manual — ada data yang tidak konsisten.
                @else
                    belum memenuhi ambang survei (skor &lt; {{ config('bantuan.ambang_rekomendasi') }}).
                @endif
            </div>
        </div>

        {{-- ===== Panel aksi sesuai peran & status ===== --}}
        @if ($role === 'operator' && $a->status === S::Diajukan)
            <form class="card" method="POST" action="{{ route('applications.verify', $a) }}">
                @csrf
                <h2>Verifikasi dokumen</h2>
                <p class="muted small">Cocokkan SKTM &amp; KK dengan data yang diisi.</p>
                <div class="field">
                    <label for="catatan">Catatan <span class="muted">(wajib jika minta perbaikan)</span></label>
                    <textarea id="catatan" name="catatan" rows="3">{{ old('catatan') }}</textarea>
                </div>
                <label class="check small" style="margin-bottom:12px"><input type="checkbox" name="lanjut" value="1" checked> Buka pengajuan berikutnya setelah simpan</label>
                <div class="grid g2">
                    <button name="keputusan" value="valid" class="btn success block">✓ Dokumen valid</button>
                    <button name="keputusan" value="perbaikan" class="btn danger block">Minta perbaikan</button>
                </div>
            </form>
        @elseif ($role === 'operator' && $a->status === S::Terverifikasi)
            <form class="card" method="POST" action="{{ route('applications.verify', $a) }}">
                @csrf
                <h2>Batalkan verifikasi</h2>
                <p class="muted small">Gunakan jika ternyata ada dokumen yang bermasalah.</p>
                <div class="field"><textarea name="catatan" rows="2" placeholder="Alasan…" required></textarea></div>
                <button name="keputusan" value="perbaikan" class="btn danger block">Kembalikan untuk perbaikan</button>
            </form>
        @endif

        @if ($role === 'asesor' && $a->status === S::Terverifikasi)
            <form class="card" method="POST" action="{{ route('applications.assess', $a) }}">
                @csrf
                <h2>Penilaian asesor</h2>
                <p class="muted small">Alasan wajib diisi jika keputusan berbeda dari saran sistem.</p>
                <div class="field">
                    <label for="catatan">Catatan / alasan</label>
                    <textarea id="catatan" name="catatan" rows="3">{{ old('catatan') }}</textarea>
                </div>
                <label class="check small" style="margin-bottom:12px"><input type="checkbox" name="lanjut" value="1" checked> Buka pengajuan berikutnya setelah simpan</label>
                <div class="grid g2">
                    <button name="keputusan" value="rekomendasi" class="btn success block">Lanjut survei</button>
                    <button name="keputusan" value="tolak" class="btn danger block">Tidak direkomendasikan</button>
                </div>
            </form>
        @endif

        @if ($role === 'asesor' && $a->status === S::Direkomendasikan)
            <form class="card" method="POST" action="{{ route('applications.survey', $a) }}">
                @csrf
                <h2>Hasil survei rumah</h2>
                <div class="field">
                    <label for="tanggal_survei">Tanggal survei</label>
                    <input type="date" id="tanggal_survei" name="tanggal_survei" value="{{ old('tanggal_survei', now()->format('Y-m-d')) }}" max="{{ now()->format('Y-m-d') }}" required>
                </div>
                <div class="field">
                    <label for="catatan_s">Temuan survei</label>
                    <textarea id="catatan_s" name="catatan" rows="4" required placeholder="Kondisi rumah, kesesuaian data, dll.">{{ old('catatan') }}</textarea>
                </div>
                <div class="grid g2">
                    <button name="hasil" value="layak" class="btn success block">Layak</button>
                    <button name="hasil" value="tidak_layak" class="btn danger block">Tidak layak</button>
                </div>
            </form>
        @endif

        @if ($a->catatan_operator || $a->catatan_asesor || $a->catatan_survei)
            <div class="card small">
                @if ($a->catatan_operator)<p><strong>Operator:</strong> {{ $a->catatan_operator }}</p>@endif
                @if ($a->catatan_asesor)<p><strong>Asesor:</strong> {{ $a->catatan_asesor }}</p>@endif
                @if ($a->catatan_survei)<p style="margin-bottom:0"><strong>Survei ({{ $a->tanggal_survei?->format('d/m/Y') }}):</strong> {{ $a->catatan_survei }}</p>@endif
            </div>
        @endif
    </div>
</div>
@endsection
