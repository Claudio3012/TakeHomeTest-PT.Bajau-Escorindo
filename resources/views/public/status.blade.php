@extends('layouts.app')
@section('title', 'Status Pengajuan')
@section('container-class', 'narrow')
@section('content')
@php $a = $application; use App\Enums\ApplicationStatus as S; @endphp

<div class="card">
    <div class="page-head" style="margin-bottom:8px">
        <div>
            <div class="muted small">Kode registrasi</div>
            <span class="kode">{{ $a->kode }}</span>
        </div>
        <div style="text-align:right">
            <div class="muted small">Status saat ini</div>
            @include('partials.badge', ['enum' => $a->status])
        </div>
    </div>
    <dl class="kv">
        <dt>Nama</dt><dd>{{ $a->student->nama }}</dd>
        <dt>NISN</dt><dd>{{ $a->student->nisn }}</dd>
        <dt>Kelas</dt><dd>{{ $a->student->kelas }}</dd>
        <dt>Periode</dt><dd>{{ $a->periode }}</dd>
        <dt>Tanggal pengajuan</dt><dd>{{ $a->created_at->translatedFormat('d F Y, H:i') }}</dd>
    </dl>
</div>

<div class="card">
    @switch($a->status)
        @case(S::Diajukan)
            <p style="margin:0">Pengajuan Anda sedang menunggu pemeriksaan dokumen oleh operator sekolah.</p>
            @break
        @case(S::PerluPerbaikan)
            <div class="alert warn" style="margin-bottom:12px"><strong>Perlu perbaikan:</strong> {{ $a->catatan_operator }}</div>
            <a href="{{ route('public.edit', $a->kode) }}" class="btn primary">Perbaiki Data</a>
            @break
        @case(S::Terverifikasi)
            <p style="margin:0">Dokumen Anda sudah diverifikasi. Pengajuan sedang dinilai oleh asesor.</p>
            @break
        @case(S::Direkomendasikan)
            <p style="margin:0">Selamat, Anda lolos seleksi awal. Petugas sekolah akan menghubungi Anda untuk <strong>jadwal survei rumah</strong>.</p>
            @break
        @case(S::TidakDirekomendasikan)
            <p style="margin:0">Mohon maaf, berdasarkan hasil penilaian, pengajuan Anda belum dapat dilanjutkan ke tahap survei pada periode ini.</p>
            @break
        @case(S::Layak)
            <p style="margin:0"><strong>Selamat!</strong> Anda dinyatakan layak menerima bantuan biaya pendidikan. Informasi pencairan akan disampaikan oleh sekolah.</p>
            @break
        @case(S::TidakLayak)
            <p style="margin:0">Mohon maaf, berdasarkan hasil survei, Anda belum dinyatakan layak menerima bantuan pada periode ini.</p>
            @break
    @endswitch
</div>
<p class="muted small">Simpan kode registrasi Anda. Halaman ini hanya bisa dibuka kembali melalui menu <a href="{{ route('public.status') }}">Cek Status</a>.</p>
@endsection
