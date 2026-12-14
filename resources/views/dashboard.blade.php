@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
@php
    use App\Enums\ApplicationStatus as S;
    $isOperator = auth()->user()->role->value === 'operator';
    $maxDist = max(1, max($distribusi));
    $ambang = config('bantuan.ambang_rekomendasi');
@endphp
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="muted" style="margin:0">Periode {{ config('bantuan.periode_aktif') }} · {{ number_format($total) }} pengajuan</p>
    </div>
    @if($isOperator)
        <div><a href="{{ route('applications.create') }}" class="btn primary">+ Input Pengajuan</a> <a href="{{ route('import.create') }}" class="btn">Import CSV</a></div>
    @endif
</div>

<div class="grid g4">
    <div class="card stat">
        <div class="label">Menunggu verifikasi dokumen</div>
        <div class="value">{{ number_format($antreanVerifikasi) }}</div>
        <a href="{{ route('applications.index', ['status' => S::Diajukan->value]) }}">Buka antrean operator →</a>
    </div>
    <div class="card stat">
        <div class="label">Menunggu penilaian asesor</div>
        <div class="value">{{ number_format($antreanPenilaian) }}</div>
        <a href="{{ route('applications.index', ['status' => S::Terverifikasi->value]) }}">Buka antrean asesor →</a>
    </div>
    <div class="card stat">
        <div class="label">Lanjut survei rumah</div>
        <div class="value">{{ number_format($antreanSurvei) }}</div>
        <a href="{{ route('applications.index', ['status' => S::Direkomendasikan->value]) }}">Daftar survei →</a>
    </div>
    <div class="card stat">
        <div class="label">Data perlu dicek (red flag)</div>
        <div class="value" style="color:var(--red)">{{ number_format($berFlag) }}</div>
        <a href="{{ route('applications.index', ['flag' => 1]) }}">Lihat →</a>
    </div>
</div>

<div class="grid g2">
    <div class="card">
        <h2>Distribusi skor</h2>
        <div class="chart">
            @foreach ($distribusi as $i => $n)
                <div class="col" title="{{ $n }} siswa">
                    <em>{{ $n }}</em>
                    <div @class(['b', 'hi' => $i * 10 >= $ambang]) style="height: {{ round($n / $maxDist * 100) }}%"></div>
                    <small>{{ $i * 10 }}–{{ $i === 9 ? 100 : $i * 10 + 9 }}</small>
                </div>
            @endforeach
        </div>
        <p class="muted small" style="margin:8px 0 0">Batang merah: skor ≥ {{ $ambang }} (ambang saran survei).</p>
    </div>
    <div class="card">
        <h2>Rekap</h2>
        <table>
            <tr><th>Status</th><th class="num">Jumlah</th></tr>
            @foreach ($statuses as $st)
                <tr>
                    <td><a href="{{ route('applications.index', ['status' => $st->value]) }}">@include('partials.badge', ['enum' => $st])</a></td>
                    <td class="num">{{ number_format($perStatus[$st->value] ?? 0) }}</td>
                </tr>
            @endforeach
        </table>
        <table style="margin-top:12px">
            <tr><th>Kategori prioritas</th><th class="num">Jumlah</th></tr>
            @foreach ($kategoris as $k)
                <tr>
                    <td><a href="{{ route('applications.index', ['kategori' => $k->value]) }}">@include('partials.badge', ['enum' => $k])</a></td>
                    <td class="num">{{ number_format($perKategori[$k->value] ?? 0) }}</td>
                </tr>
            @endforeach
        </table>
    </div>
</div>
@endsection
