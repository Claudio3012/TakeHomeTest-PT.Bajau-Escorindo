@extends('layouts.app')
@section('title', 'Beranda')
@section('content')
<div class="hero">
    <h1>Program Bantuan Biaya Pendidikan</h1>
    <p>Ajukan bantuan secara online tanpa antre ke ruang operator. Data Anda langsung dinilai secara konsisten, dan statusnya bisa dipantau kapan saja.</p>
    <a href="{{ route('public.create') }}" class="btn primary">Ajukan Bantuan</a>
    <a href="{{ route('public.status') }}" class="btn">Cek Status Pengajuan</a>
</div>

<div class="grid g2">
    <div class="card">
        <h2>Alur pengajuan</h2>
        <ol class="steps">
            <li><strong>Isi formulir online</strong> dan unggah SKTM serta Kartu Keluarga.</li>
            <li><strong>Simpan kode registrasi</strong> untuk memantau status.</li>
            <li><strong>Operator memverifikasi dokumen.</strong> Jika ada kekurangan, Anda bisa memperbaiki data dari halaman status.</li>
            <li><strong>Asesor menilai</strong> berdasarkan skor sistem dan menentukan siswa yang lanjut ke survei rumah.</li>
            <li><strong>Survei rumah</strong> dan keputusan akhir dari sekolah.</li>
        </ol>
    </div>
    <div class="card">
        <h2>Siapkan sebelum mengisi</h2>
        <ul>
            <li>NISN siswa (10 digit)</li>
            <li>Penghasilan ayah dan ibu per bulan</li>
            <li>Jumlah anggota keluarga sesuai KK</li>
            <li>Daya listrik rumah (lihat meteran/tagihan PLN)</li>
            <li>Nomor dan scan/foto <strong>SKTM</strong> dari kelurahan/desa</li>
            <li>Scan/foto <strong>Kartu Keluarga</strong></li>
        </ul>
        <p class="muted small">Periode pengajuan aktif: <strong>{{ config('bantuan.periode_aktif') }}</strong></p>
    </div>
</div>
@endsection
