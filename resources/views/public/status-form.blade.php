@extends('layouts.app')
@section('title', 'Cek Status')
@section('container-class', 'narrow')
@section('content')
<div class="card" style="max-width:460px;margin:30px auto">
    <h1>Cek Status Pengajuan</h1>
    <p class="muted">Masukkan NISN dan kode registrasi yang Anda terima setelah mengajukan.</p>
    <form method="POST" action="{{ route('public.status.check') }}">
        @csrf
        <div class="field">
            <label for="nisn">NISN</label>
            <input type="text" id="nisn" name="nisn" inputmode="numeric" maxlength="10" value="{{ old('nisn') }}" required>
        </div>
        <div class="field">
            <label for="kode">Kode registrasi</label>
            <input type="text" id="kode" name="kode" placeholder="BP-XXXXXX" value="{{ old('kode') }}" required>
        </div>
        <button class="btn primary block">Cek Status</button>
    </form>
</div>
@endsection
