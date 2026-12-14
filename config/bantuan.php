<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Penilaian Awal Bantuan Pendidikan
|--------------------------------------------------------------------------
|
| Semua bobot dan ambang batas penilaian diletakkan di sini agar sekolah
| bisa menyesuaikan kebijakan tanpa mengubah kode. Total bobot maksimum = 100.
|
| Format tier: [batas_atas_inklusif => poin]. Nilai pertama yang memenuhi dipakai.
|
*/

return [

    // Periode pengajuan yang sedang dibuka.
    'periode_aktif' => env('BANTUAN_PERIODE', '2026/2027'),

    'bobot' => [

        // Penghasilan total orang tua per bulan dibagi jumlah anggota keluarga (Rp).
        // Acuan kasar: garis kemiskinan nasional ± Rp 600 ribu/kapita/bulan.
        'penghasilan_per_kapita' => [
            'maks' => 35,
            'tier' => [
                500_000 => 35,
                750_000 => 30,
                1_000_000 => 24,
                1_500_000 => 16,
                2_500_000 => 8,
                PHP_INT_MAX => 0,
            ],
        ],

        // Jumlah anggota keluarga dalam satu KK (minimal) => poin.
        'anggota_keluarga' => [
            'maks' => 10,
            'tier_min' => [
                7 => 10,
                6 => 8,
                5 => 6,
                4 => 4,
                1 => 2,
            ],
        ],

        'status_orang_tua' => [
            'maks' => 15,
            'nilai' => [
                'yatim_piatu' => 15,
                'yatim' => 10,
                'piatu' => 10,
                'lengkap' => 0,
            ],
        ],

        'pekerjaan_orang_tua' => [
            'maks' => 10,
            'nilai' => [
                'tidak_bekerja' => 10,
                'buruh_harian' => 8,
                'petani_nelayan' => 7,
                'pedagang_kecil' => 5,
                'karyawan_swasta' => 3,
                'wiraswasta' => 2,
                'pns_tni_polri' => 0,
            ],
        ],

        'status_rumah' => [
            'maks' => 10,
            'nilai' => [
                'menumpang' => 10,
                'sewa' => 7,
                'milik_sendiri' => 2,
            ],
        ],

        // Daya listrik terpasang (VA) => poin.
        'daya_listrik' => [
            'maks' => 10,
            'nilai' => [
                450 => 10,
                900 => 7,
                1300 => 3,
                2200 => 0,
            ],
        ],

        // Terdaftar penerima program pemerintah (KIP / PKH / KKS).
        'program_pemerintah' => [
            'maks' => 10,
        ],
    ],

    // Kategori prioritas berdasarkan skor total (skor minimal => kategori).
    'kategori' => [
        70 => 'sangat_prioritas',
        55 => 'prioritas',
        40 => 'dipertimbangkan',
        0 => 'tidak_prioritas',
    ],

    // Skor minimal agar sistem MENYARANKAN siswa lanjut ke survei rumah.
    // Keputusan akhir tetap di tangan asesor.
    'ambang_rekomendasi' => 55,

    // Ambang untuk pemeriksaan konsistensi data (red flag).
    'flag' => [
        'per_kapita_rendah_listrik_besar' => 1_000_000,
    ],
];
