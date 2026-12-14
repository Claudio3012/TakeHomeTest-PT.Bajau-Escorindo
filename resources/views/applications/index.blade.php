@extends('layouts.app')
@section('title', 'Daftar Pengajuan')
@section('content')
@php use App\Support\Format; @endphp
<div class="page-head">
    <div>
        <h1>Daftar Pengajuan</h1>
        <p class="muted" style="margin:0">Diurutkan dari skor tertinggi (paling membutuhkan). Periode {{ config('bantuan.periode_aktif') }}.</p>
    </div>
    <div>
        <a href="{{ route('applications.export', request()->query()) }}" class="btn">⬇ Ekspor CSV</a>
        @if(auth()->user()->role->value === 'operator')
            <a href="{{ route('applications.create') }}" class="btn primary">+ Input Pengajuan</a>
        @endif
    </div>
</div>

<form class="card filters" method="GET">
    <input type="text" name="q" placeholder="Cari nama, NISN, atau kode…" value="{{ request('q') }}">
    <select name="status">
        <option value="">Semua status</option>
        @foreach ($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
    </select>
    <select name="kategori">
        <option value="">Semua kategori</option>
        @foreach ($kategoris as $k => $v)<option value="{{ $k }}" @selected(request('kategori') === $k)>{{ $v }}</option>@endforeach
    </select>
    <select name="flag">
        <option value="">Semua data</option>
        <option value="1" @selected(request('flag') === '1')>Ada red flag</option>
        <option value="0" @selected(request('flag') === '0')>Tanpa red flag</option>
    </select>
    <select name="sort">
        <option value="skor">Urut: skor tertinggi</option>
        <option value="terbaru" @selected(request('sort') === 'terbaru')>Urut: terbaru</option>
        <option value="nama" @selected(request('sort') === 'nama')>Urut: nama</option>
    </select>
    <button class="btn primary">Terapkan</button>
    @if(request()->hasAny(['q','status','kategori','flag','sort']))<a href="{{ route('applications.index') }}" class="btn">Reset</a>@endif
</form>

<div class="card table-card">
    <table>
        <thead>
            <tr>
                <th>Kode</th><th>Siswa</th><th class="num">Penghasilan/kapita</th><th>Skor</th>
                <th>Kategori</th><th>Status</th><th>Catatan</th>
            </tr>
        </thead>
        <tbody>
        @forelse ($applications as $a)
            <tr>
                <td><a href="{{ route('applications.show', $a) }}"><strong>{{ $a->kode }}</strong></a><div class="muted small">{{ ucfirst($a->sumber) }}</div></td>
                <td>{{ $a->student->nama }}<div class="muted small">{{ $a->student->nisn }} · {{ $a->student->kelas }}</div></td>
                <td class="num">{{ Format::rupiah($a->penghasilanPerKapita()) }}</td>
                <td style="white-space:nowrap"><span class="mini-bar"><span style="width:{{ $a->skor }}%"></span></span><strong>{{ $a->skor }}</strong></td>
                <td>@include('partials.badge', ['enum' => $a->kategori])</td>
                <td>@include('partials.badge', ['enum' => $a->status])</td>
                <td>
                    @if (!empty($a->flags))
                        <span class="badge red" title="{{ implode("\n", array_column($a->flags, 'pesan')) }}">⚠ {{ count($a->flags) }} flag</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted" style="text-align:center;padding:30px">Tidak ada data.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $applications->links('partials.pagination') }}
</div>
@endsection
