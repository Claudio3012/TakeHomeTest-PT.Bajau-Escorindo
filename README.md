# SIBADIK — Sistem Bantuan Pendidikan

Aplikasi web sederhana untuk **pengajuan, verifikasi, dan penilaian awal bantuan biaya pendidikan** siswa,
sebelum tahap survei rumah. Dibangun dengan **PHP 8.2+ / Laravel 11 / SQLite**.

> Take Home Test — Software Engineer · Claudio Hendy Margono

---

## 1. Pemahaman terhadap masalah

Proses saat ini (lebih dari 1.000 siswa):

```
Siswa kumpulkan berkas → serahkan ke operator → operator ketik ulang ke Excel
→ asesor menilai manual → survei rumah → keputusan
```

Masalah utamanya:

| Masalah | Penyebab | Dampak |
|---|---|---|
| **Butuh waktu & tenaga besar** | Operator mengetik ulang data 1.000+ siswa; asesor membaca satu per satu tanpa urutan prioritas | Antrean panjang, survei terlambat |
| **Risiko salah input** | Data berpindah tangan (kertas → Excel) tanpa validasi; Excel tidak mencegah NISN ganda, angka tidak wajar, atau sel kosong | Siswa salah dinilai / tercecer |
| **Penilaian tidak konsisten** | Tidak ada kriteria baku; tiap asesor punya standar sendiri | Keputusan sulit dipertanggungjawabkan |
| **Tidak ada jejak** | Excel tidak mencatat siapa mengubah apa dan kapan | Sulit diaudit, rawan sengketa |

Sekolah tidak meminta seluruh keputusan diotomasi. Yang diminta adalah otomasi **administrasi, pengolahan data,
dan penilaian awal**. Survei rumah dan keputusan akhir tetap dilakukan manusia.

## 2. Pendekatan penyelesaian

### Prinsip
1. **Data diinput sekali, di sumbernya.** Siswa/orang tua mengisi formulir online sendiri. Operator tidak lagi
   mengetik ulang; tugasnya bergeser menjadi *memverifikasi* dokumen.
2. **Validasi di pintu masuk.** Form online, input operator, dan import CSV memakai **aturan validasi yang sama**
   (`app/Support/ApplicationRules.php`).
3. **Penilaian berbasis aturan yang transparan**, bukan *black box*. Setiap poin bisa dijelaskan ke asesor
   maupun orang tua, dan bobotnya bisa diubah sekolah di satu file konfigurasi.
4. **Sistem menyarankan, manusia memutuskan.** Asesor boleh tidak setuju dengan saran sistem, tetapi
   **wajib menulis alasannya**. Ini menjaga konsistensi tanpa menghilangkan penilaian profesional.
5. **Semua perubahan status tercatat** (siapa, kapan, dari status apa ke status apa, dan catatannya).

### Alur di aplikasi

```
 [Siswa: form online]  [Operator: input manual]  [Operator: import CSV dari Excel]
          └──────────────────────┬──────────────────────┘
                                 ▼
                ┌──────── Validasi + Skor otomatis + Cek konsistensi (red flag)
                ▼
           DIAJUKAN ──(operator: dokumen kurang)──► PERLU PERBAIKAN ──(siswa perbaiki online)──┐
                │                                                                             │
                │◄────────────────────────────────────────────────────────────────────────────┘
       (operator: dokumen valid)
                ▼
          TERVERIFIKASI ──(asesor, dibantu saran sistem)──► TIDAK DIREKOMENDASIKAN
                │
                ▼
         DIREKOMENDASIKAN SURVEI ──(asesor input hasil survei)──► LAYAK / TIDAK LAYAK
```

### Fitur utama

| Untuk | Fitur |
|---|---|
| **Siswa / orang tua** | Form pengajuan online + unggah SKTM & KK, kode registrasi, cek status (NISN + kode), perbaiki data sendiri jika diminta operator |
| **Operator** | Antrean verifikasi (urut skor tertinggi), verifikasi / minta perbaikan, input manual, **import CSV dari Excel** dengan mode *validasi saja* dan laporan error per baris |
| **Asesor** | Rincian skor per kriteria, saran sistem, daftar red flag, keputusan lanjut survei (alasan wajib jika menyimpang dari saran), input hasil survei |
| **Semua petugas** | Dashboard (antrean per tahap, distribusi skor, rekap), filter & pencarian, **ekspor CSV** (mis. daftar siswa untuk tim survei), riwayat/audit trail tiap pengajuan |

### Model penilaian awal (skor 0–100)

Bobot ada di [`config/bantuan.php`](config/bantuan.php).

| Kriteria | Maks | Aturan |
|---|---:|---|
| Penghasilan per kapita (total penghasilan ortu ÷ anggota keluarga) | 35 | ≤ 500 rb: 35 · ≤ 750 rb: 30 · ≤ 1 jt: 24 · ≤ 1,5 jt: 16 · ≤ 2,5 jt: 8 · lebih: 0 |
| Jumlah anggota keluarga | 10 | ≥ 7: 10 · 6: 8 · 5: 6 · 4: 4 · ≤ 3: 2 |
| Status orang tua | 15 | Yatim piatu: 15 · Yatim / piatu: 10 · Lengkap: 0 |
| Pekerjaan orang tua | 10 | Tidak bekerja 10 · Buruh harian 8 · Petani/nelayan 7 · Pedagang kecil 5 · Karyawan 3 · Wiraswasta 2 · PNS/TNI/Polri 0 |
| Status tempat tinggal | 10 | Menumpang 10 · Sewa 7 · Milik sendiri 2 |
| Daya listrik | 10 | 450 VA: 10 · 900 VA: 7 · 1.300 VA: 3 · ≥ 2.200 VA: 0 |
| Penerima KIP / PKH / KKS | 10 | Ya: 10 |

**Kategori:** ≥ 70 *Sangat prioritas* · 55–69 *Prioritas* · 40–54 *Dipertimbangkan* · < 40 *Tidak prioritas*.

**Saran survei** muncul jika skor ≥ 55 **dan** tidak ada red flag.

**Red flag (cek konsistensi).** Flag ini tidak mengurangi skor, tetapi membuat sistem tidak menyarankan survei
secara otomatis sehingga asesor wajib melihatnya. Sengaja dibatasi pada data yang **saling bertentangan**:
- Listrik ≥ 2.200 VA, padahal penghasilan per kapita ≤ Rp 1 jt
- Status yatim/piatu, tetapi penghasilan ayah/ibu terisi
- Orang tua "tidak bekerja", tetapi penghasilan > Rp 2 jt
- Orang tua PNS/TNI/Polri/BUMN dengan skor kemiskinan tinggi (perlu konfirmasi slip gaji)

## 3. Asumsi dan keputusan teknis

### Asumsi bisnis
- Satu siswa hanya boleh punya **satu pengajuan per periode** (dijaga di aplikasi dan *unique index* database).
- Data ekonomi yang dinilai adalah data yang umum ada di SKTM/KK dan formulir sekolah. Kriteria & bobot adalah
  **usulan awal**; sekolah dapat mengubahnya di `config/bantuan.php` tanpa menyentuh kode.
- "Penghasilan per kapita" dipakai sebagai kriteria terberat karena lebih adil daripada penghasilan total
  (penghasilan Rp 3 jt untuk 7 orang ≠ Rp 3 jt untuk 3 orang). Batas tertinggi mengacu kasar ke garis kemiskinan.
- **Dokumen disimulasikan**: sistem hanya menyimpan file dan nomor SKTM. Keaslian diperiksa manual oleh operator
  (sesuai ketentuan soal: tanpa integrasi verifikasi eksternal).
- Ada dua peran petugas: **operator** (administrasi & verifikasi) dan **asesor** (penilaian & hasil survei).
  Siswa tidak perlu akun. Akses status memakai NISN + kode registrasi.
- Data yang diubah setelah terverifikasi akan **kembali ke antrean verifikasi** agar operator mengecek ulang.

### Keputusan teknis

| Keputusan | Alasan |
|---|---|
| **Laravel 11 + Blade (server-side rendering)** | Cepat dibangun, mudah dijalankan, tanpa build frontend (tanpa Node/Vite). CSS ditulis manual di `public/css/app.css`. |
| **SQLite** | Tanpa setup server DB, cukup untuk demo. Bisa diganti MySQL lewat `.env` tanpa ubah kode. |
| **Penilaian berbasis aturan, bukan ML** | Tidak ada data historis untuk melatih model. Aturan transparan lebih mudah diterima dan diaudit untuk keputusan bantuan. |
| **Semua transisi status lewat satu service** (`ApplicationWorkflow`) | Aturan alur ada di satu tempat: status yang valid, catatan wajib, dan log audit. Controller tetap tipis. |
| **Satu set aturan validasi untuk semua jalur input** (`ApplicationRules`) | Data dari form, operator, dan import CSV punya standar kualitas yang sama. |
| **Enum PHP untuk status & pilihan** | Mencegah nilai liar (mis. typo status) dan menyatukan label tampilan. |
| **Skor & rincian disimpan (bukan dihitung saat tampil)** | Daftar bisa diurutkan/difilter cepat; rincian skor saat dinilai tetap terekam. Dihitung ulang otomatis setiap data berubah. |
| **Import CSV (bukan .xlsx)** | Semua versi Excel bisa *Save As CSV*. Pemisah `;` (default Excel Indonesia) dan `,` didukung; format seperti "Rp 1.500.000", "Laki-laki", "dd/mm/yyyy", dan label "Buruh Harian" dinormalisasi. |
| **Mode "validasi saja" pada import** | Operator bisa memperbaiki file Excel dulu sebelum data benar-benar masuk. |
| **File dokumen di disk private** | Dokumen pribadi (KK/SKTM) tidak bisa diakses publik, hanya lewat route yang butuh login. |
| **Seeder deterministik** (`fake()->seed(2026)`) | Data demo selalu sama, sehingga demo dapat diulang. |

## 4. Cara menjalankan

**Prasyarat:** PHP ≥ 8.2 (ekstensi `pdo_sqlite`, `mbstring`, `fileinfo`) dan Composer.

```bash
composer install
composer run setup        # buat .env, APP_KEY, database SQLite, migrasi + data demo
php artisan serve
```

Buka **http://127.0.0.1:8000**

<details>
<summary>Langkah manual (jika <code>composer run setup</code> tidak dipakai)</summary>

```bash
cp .env.example .env               # Windows: copy .env.example .env
php artisan key:generate
php -r "touch('database/database.sqlite');"
php artisan migrate --seed
php artisan serve
```
</details>

### Akun demo (password: `password`)

| Peran | Email |
|---|---|
| Operator sekolah | `operator@sekolah.test` |
| Asesor | `asesor@sekolah.test` |

### Data sampel
- **Seeder**: 1.200 siswa sintetis dengan profil ekonomi yang realistis (miskin/rentan/mampu) dan status tersebar di
  semua tahap alur, termasuk ±5% data yang sengaja dibuat tidak konsisten agar red flag terlihat.
  Reset kapan saja: `php artisan migrate:fresh --seed`.
- **`sample-data/import-pengajuan-contoh.csv`**: 44 baris untuk mencoba fitur import (format Excel Indonesia,
  pemisah `;`). Empat baris terakhir sengaja salah (NISN tidak valid, NISN duplikat, pekerjaan tidak dikenal,
  SKTM kosong) untuk menunjukkan laporan error.

### Skenario demo (± 5 menit)
1. **Siswa** → *Ajukan Bantuan* → isi form → dapat kode registrasi → *Cek Status*.
2. **Operator** → Dashboard → *Buka antrean operator* → pengajuan teratas → cek dokumen → *Dokumen valid*
   (otomatis lanjut ke pengajuan berikutnya). Coba juga *Minta perbaikan*, lalu sebagai siswa perbaiki data dari halaman status.
3. **Operator** → *Import CSV* → unggah file contoh dengan "validasi saja" → lihat laporan error → proses ulang tanpa centang.
4. **Asesor** → *Buka antrean asesor* → lihat rincian skor & saran → coba memutuskan berbeda dari saran
   tanpa alasan (akan ditolak sistem).
5. **Asesor** → *Daftar survei* → *Ekspor CSV* untuk tim survei → input hasil survei → status akhir *Layak / Tidak layak*.

### Menjalankan tes

```bash
composer test          # atau: vendor/bin/phpunit
```

19 tes (81 assertion) mencakup perhitungan skor & batas tier, red flag, pengajuan online + dokumen, hak akses
per peran, alur lengkap sampai hasil survei, aturan alasan wajib untuk asesor, perbaikan data oleh siswa, dan
import CSV (baris valid/gagal, duplikat, mode validasi saja, file contoh).

## 5. Struktur kode

```
app/
├── Enums/                      Status pengajuan, pekerjaan, status ortu, rumah, kategori, peran
├── Services/
│   ├── ScoringService.php      Skor 0–100, kategori, rincian per kriteria, red flag
│   ├── ApplicationWorkflow.php Satu-satunya tempat transisi status + audit log
│   └── CsvImporter.php         Import & normalisasi data dari Excel/CSV
├── Support/ApplicationRules.php Aturan validasi bersama
├── Http/Controllers/           Public (siswa), Auth, Dashboard, Application, Import
└── Models/                     Student, Application, ApplicationLog, User
config/bantuan.php              Bobot, ambang kategori, ambang saran survei, periode aktif
database/seeders/               1.200 data sintetis
sample-data/                    CSV contoh untuk import
tests/                          Unit (skor) & Feature (alur, akses, import)
```

## 6. Keterbatasan & potensi pengembangan

**Keterbatasan saat ini**
- Verifikasi dokumen masih manual. Tidak ada OCR atau pengecekan ke Dukcapil/DTKS.
- Bobot penilaian adalah usulan dan **belum dikalibrasi** dengan data keputusan sekolah sebelumnya.
- Data ekonomi berasal dari pengakuan siswa/orang tua. Red flag hanya menangkap ketidakkonsistenan yang jelas.
- Satu periode aktif, tanpa kuota anggaran, dan tanpa manajemen akun petugas lewat UI (akun dibuat lewat seeder).
- Notifikasi ke siswa belum ada; siswa harus membuka halaman cek status sendiri.
- Import hanya CSV. Untuk data yang sangat besar, proses import sebaiknya dijalankan sebagai *queue job*.

**Pengembangan berikutnya**
1. **Kalibrasi bobot** memakai data keputusan tahun sebelumnya, misalnya dengan membandingkan skor terhadap
   hasil survei (*layak/tidak*) untuk menyesuaikan ambang.
2. **Kuota & simulasi anggaran:** tetapkan jumlah penerima/anggaran, lalu sistem membuat daftar peringkat final.
3. **Integrasi data:** cek NISN ke Dapodik, cek status DTKS/KIP, dan OCR nomor SKTM/KK untuk mengurangi verifikasi manual.
4. **Modul survei mobile** untuk tim survei, dengan checklist kondisi rumah, foto, dan geotag.
5. **Notifikasi WhatsApp/email** saat status berubah atau perlu perbaikan.
6. Manajemen pengguna & peran (mis. kepala sekolah sebagai pemberi keputusan akhir), multi-periode, laporan PDF.
7. Deteksi duplikasi lanjutan, misalnya satu KK untuk beberapa siswa (kakak-adik), agar penilaian per keluarga lebih adil.
