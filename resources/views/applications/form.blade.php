@extends('layouts.app')
@section('title', $application ? 'Ubah Pengajuan' : 'Input Pengajuan')
@section('container-class', 'narrow')
@section('content')
<div class="page-head">
    <div>
        <a href="{{ $application ? route('applications.show', $application) : route('applications.index') }}" class="small">← Kembali</a>
        <h1>{{ $application ? 'Ubah Data '.$application->kode : 'Input Pengajuan (Operator)' }}</h1>
        <p class="muted" style="margin:0">
            {{ $application ? 'Skor akan dihitung ulang. Pengajuan yang sudah terverifikasi akan kembali ke antrean verifikasi.' : 'Untuk siswa yang menyerahkan berkas secara langsung.' }}
        </p>
    </div>
</div>
<form method="POST" enctype="multipart/form-data"
      action="{{ $application ? route('applications.update', $application) : route('applications.store') }}">
    @csrf
    @if($application) @method('PUT') @endif
    @include('partials.application-fields', ['application' => $application, 'fileRequired' => false])
    <button class="btn primary">Simpan</button>
</form>
@endsection
