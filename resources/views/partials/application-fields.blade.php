@php
    use App\Enums\PekerjaanOrangTua;
    use App\Enums\StatusOrangTua;
    use App\Enums\StatusRumah;
    use App\Support\ApplicationRules;

    $s = $application?->student;
    $a = $application;
    $val = fn ($field, $default = null) => old($field, $default);
    $enumVal = fn ($v) => $v instanceof \BackedEnum ? $v->value : $v;
@endphp

<fieldset class="card">
    <legend>1. Data Siswa</legend>
    <div class="grid g2">
        <div class="field @error('nisn') has-err @enderror">
            <label for="nisn">NISN</label>
            <input type="text" id="nisn" name="nisn" inputmode="numeric" maxlength="10" value="{{ $val('nisn', $s?->nisn) }}" @disabled($a) required>
            <div class="hint">{{ $a ? 'NISN tidak dapat diubah.' : '10 digit Nomor Induk Siswa Nasional.' }}</div>
        </div>
        <div class="field">
            <label for="nama">Nama lengkap</label>
            <input type="text" id="nama" name="nama" maxlength="100" value="{{ $val('nama', $s?->nama) }}" required>
        </div>
        <div class="field">
            <label for="kelas">Kelas</label>
            <input type="text" id="kelas" name="kelas" maxlength="20" placeholder="mis. X-2" value="{{ $val('kelas', $s?->kelas) }}" required>
        </div>
        <div class="field">
            <label for="jenis_kelamin">Jenis kelamin</label>
            <select id="jenis_kelamin" name="jenis_kelamin" required>
                <option value="">— pilih —</option>
                @foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $k => $v)
                    <option value="{{ $k }}" @selected($val('jenis_kelamin', $s?->jenis_kelamin) === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="tanggal_lahir">Tanggal lahir <span class="muted">(opsional)</span></label>
            <input type="date" id="tanggal_lahir" name="tanggal_lahir" value="{{ $val('tanggal_lahir', $s?->tanggal_lahir?->format('Y-m-d')) }}">
        </div>
        <div class="field">
            <label for="no_hp">No. HP orang tua/wali <span class="muted">(opsional)</span></label>
            <input type="text" id="no_hp" name="no_hp" placeholder="08xxxxxxxxxx" value="{{ $val('no_hp', $s?->no_hp) }}">
        </div>
    </div>
    <div class="field">
        <label for="alamat">Alamat tempat tinggal</label>
        <textarea id="alamat" name="alamat" rows="2" maxlength="255" required>{{ $val('alamat', $s?->alamat) }}</textarea>
    </div>
</fieldset>

<fieldset class="card">
    <legend>2. Kondisi Ekonomi Keluarga</legend>
    <div class="grid g2">
        <div class="field">
            <label for="penghasilan_ayah">Penghasilan ayah / bulan (Rp)</label>
            <input type="text" id="penghasilan_ayah" name="penghasilan_ayah" inputmode="numeric" value="{{ $val('penghasilan_ayah', $a?->penghasilan_ayah) }}" required>
            <div class="hint">Isi 0 jika tidak ada penghasilan / sudah meninggal.</div>
        </div>
        <div class="field">
            <label for="penghasilan_ibu">Penghasilan ibu / bulan (Rp)</label>
            <input type="text" id="penghasilan_ibu" name="penghasilan_ibu" inputmode="numeric" value="{{ $val('penghasilan_ibu', $a?->penghasilan_ibu) }}" required>
            <div class="hint">Isi 0 jika tidak ada penghasilan / sudah meninggal.</div>
        </div>
        <div class="field">
            <label for="jumlah_anggota_keluarga">Jumlah anggota keluarga (sesuai KK)</label>
            <input type="number" id="jumlah_anggota_keluarga" name="jumlah_anggota_keluarga" min="1" max="30" value="{{ $val('jumlah_anggota_keluarga', $a?->jumlah_anggota_keluarga) }}" required>
        </div>
        <div class="field">
            <label for="pekerjaan_orang_tua">Pekerjaan utama orang tua / wali</label>
            <select id="pekerjaan_orang_tua" name="pekerjaan_orang_tua" required>
                <option value="">— pilih —</option>
                @foreach (PekerjaanOrangTua::options() as $k => $v)
                    <option value="{{ $k }}" @selected($val('pekerjaan_orang_tua', $enumVal($a?->pekerjaan_orang_tua)) === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status_orang_tua">Status orang tua</label>
            <select id="status_orang_tua" name="status_orang_tua" required>
                <option value="">— pilih —</option>
                @foreach (StatusOrangTua::options() as $k => $v)
                    <option value="{{ $k }}" @selected($val('status_orang_tua', $enumVal($a?->status_orang_tua)) === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="status_rumah">Status tempat tinggal</label>
            <select id="status_rumah" name="status_rumah" required>
                <option value="">— pilih —</option>
                @foreach (StatusRumah::options() as $k => $v)
                    <option value="{{ $k }}" @selected($val('status_rumah', $enumVal($a?->status_rumah)) === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="daya_listrik">Daya listrik rumah</label>
            <select id="daya_listrik" name="daya_listrik" required>
                <option value="">— pilih —</option>
                @foreach (ApplicationRules::DAYA_LISTRIK as $k => $v)
                    <option value="{{ $k }}" @selected((string) $val('daya_listrik', $a?->daya_listrik) === (string) $k)>{{ $v }}</option>
                @endforeach
            </select>
            <div class="hint">Lihat di meteran / tagihan PLN. Pilih 450 VA jika tidak punya meteran sendiri.</div>
        </div>
        <div class="field">
            <label>&nbsp;</label>
            <label class="check"><input type="checkbox" name="penerima_program" value="1" @checked($val('penerima_program', $a?->penerima_program))> Keluarga terdaftar penerima KIP / PKH / KKS</label>
        </div>
    </div>
</fieldset>

<fieldset class="card">
    <legend>3. Dokumen Pendukung</legend>
    <div class="field">
        <label for="nomor_sktm">Nomor Surat Keterangan Tidak Mampu (SKTM)</label>
        <input type="text" id="nomor_sktm" name="nomor_sktm" maxlength="100" placeholder="mis. 474/123/KEL/2026" value="{{ $val('nomor_sktm', $a?->nomor_sktm) }}" required>
    </div>
    <div class="grid g2">
        <div class="field">
            <label for="file_sktm">Scan / foto SKTM {!! $fileRequired ? '' : '<span class="muted">(opsional)</span>' !!}</label>
            <input type="file" id="file_sktm" name="file_sktm" accept=".pdf,.jpg,.jpeg,.png" @required($fileRequired)>
            <div class="hint">PDF/JPG/PNG, maks. 2 MB. @if($a?->file_sktm) Sudah ada file — unggah lagi untuk mengganti. @endif</div>
        </div>
        <div class="field">
            <label for="file_kk">Scan / foto Kartu Keluarga {!! $fileRequired ? '' : '<span class="muted">(opsional)</span>' !!}</label>
            <input type="file" id="file_kk" name="file_kk" accept=".pdf,.jpg,.jpeg,.png" @required($fileRequired)>
            <div class="hint">PDF/JPG/PNG, maks. 2 MB. @if($a?->file_kk) Sudah ada file — unggah lagi untuk mengganti. @endif</div>
        </div>
    </div>
    <p class="muted small" style="margin:0">Dokumen disimulasikan: sistem hanya menyimpan file, keasliannya diperiksa manual oleh operator.</p>
</fieldset>
