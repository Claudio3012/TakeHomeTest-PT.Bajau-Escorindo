@extends('layouts.app')
@section('title', 'Import CSV')
@section('container-class', 'narrow')
@section('content')
<div class="page-head">
    <div>
        <h1>Import Data dari Excel / CSV</h1>
        <p class="muted" style="margin:0">Untuk memindahkan data yang selama ini dicatat di Excel. Simpan sheet sebagai <strong>CSV</strong> lalu unggah di sini.</p>
    </div>
</div>

@if ($result)
    <div @class(['alert', $result['gagal'] ? 'warn' : 'success'])>
        <strong>{{ $result['dry_run'] ? 'Hasil validasi (belum disimpan)' : 'Import selesai' }}:</strong>
        {{ $result['total'] }} baris diproses, {{ $result['berhasil'] }} {{ $result['dry_run'] ? 'valid' : 'berhasil disimpan' }}, {{ $result['gagal'] }} gagal.
    </div>
    @if ($result['errors'])
        <div class="card table-card">
            <table>
                <thead><tr><th>Baris</th><th>NISN</th><th>Masalah</th></tr></thead>
                <tbody>
                @foreach ($result['errors'] as $e)
                    <tr>
                        <td>{{ $e['baris'] }}</td>
                        <td>{{ $e['nisn'] ?? '-' }}</td>
                        <td><ul style="margin:0;padding-left:16px">@foreach ($e['pesan'] as $p)<li>{{ $p }}</li>@endforeach</ul></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endif

<form class="card" method="POST" action="{{ route('import.store') }}" enctype="multipart/form-data">
    @csrf
    <div class="field">
        <label for="file">File CSV</label>
        <input type="file" id="file" name="file" accept=".csv,.txt" required>
        <div class="hint">Pemisah koma (,) atau titik koma (;) didukung. Maks. 5 MB.</div>
    </div>
    <label class="check" style="margin-bottom:14px"><input type="checkbox" name="dry_run" value="1" checked> Validasi saja dulu (tidak menyimpan data)</label>
    <button class="btn primary">Proses</button>
    <a href="{{ route('import.template') }}" class="btn">⬇ Unduh template</a>
</form>

<div class="card small">
    <h3>Format kolom</h3>
    <table>
        <tr><th>Kolom</th><th>Isi</th></tr>
        <tr><td>nisn</td><td>10 digit</td></tr>
        <tr><td>jenis_kelamin</td><td>L / P</td></tr>
        <tr><td>tanggal_lahir</td><td>dd/mm/yyyy atau yyyy-mm-dd (boleh kosong)</td></tr>
        <tr><td>penghasilan_ayah, penghasilan_ibu</td><td>angka rupiah per bulan, boleh "1.500.000"</td></tr>
        <tr><td>pekerjaan_orang_tua</td><td>{{ implode(', ', App\Enums\PekerjaanOrangTua::values()) }}</td></tr>
        <tr><td>status_orang_tua</td><td>{{ implode(', ', App\Enums\StatusOrangTua::values()) }}</td></tr>
        <tr><td>status_rumah</td><td>{{ implode(', ', App\Enums\StatusRumah::values()) }}</td></tr>
        <tr><td>daya_listrik</td><td>450, 900, 1300, 2200 (nilai &gt; 2200 dianggap 2200)</td></tr>
        <tr><td>penerima_program</td><td>ya / tidak</td></tr>
    </table>
</div>
@endsection
