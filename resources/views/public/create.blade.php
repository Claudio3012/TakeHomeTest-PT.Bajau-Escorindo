@extends('layouts.app')
@section('title', $application ? 'Perbaiki Data' : 'Formulir Pengajuan')
@section('container-class', 'narrow')
@section('content')
<div class="page-head">
    <div>
        <h1>{{ $application ? 'Perbaiki Data Pengajuan' : 'Formulir Pengajuan Bantuan' }}</h1>
        <p class="muted" style="margin:0">Periode {{ config('bantuan.periode_aktif') }}. Semua isian wajib kecuali yang bertanda opsional.</p>
    </div>
</div>

@if ($application?->catatan_operator)
    <div class="alert warn"><strong>Catatan dari operator:</strong> {{ $application->catatan_operator }}</div>
@endif

<form method="POST" enctype="multipart/form-data"
      action="{{ $application ? route('public.update', $application->kode) : route('public.store') }}">
    @csrf
    @if($application) @method('PUT') @endif

    @include('partials.application-fields', ['application' => $application, 'fileRequired' => ! $application])

    <div class="card">
        <label class="check"><input type="checkbox" required> Saya menyatakan data yang diisi benar dan bersedia menerima survei rumah.</label>
        <div style="margin-top:14px"><button class="btn primary">{{ $application ? 'Kirim Perbaikan' : 'Kirim Pengajuan' }}</button></div>
    </div>
</form>
@endsection
