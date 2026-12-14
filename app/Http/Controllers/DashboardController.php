<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\KategoriPrioritas;
use App\Models\Application;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $base = Application::periode();

        $perStatus = (clone $base)->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $perKategori = (clone $base)->selectRaw('kategori, count(*) as jumlah')->groupBy('kategori')->pluck('jumlah', 'kategori');

        // Distribusi skor per rentang 10 poin
        $distribusi = array_fill(0, 10, 0);
        foreach ((clone $base)->pluck('skor') as $skor) {
            $distribusi[min(9, intdiv($skor, 10))]++;
        }

        $antreanVerifikasi = (clone $base)->where('status', ApplicationStatus::Diajukan)->count();
        $antreanPenilaian = (clone $base)->where('status', ApplicationStatus::Terverifikasi)->count();
        $antreanSurvei = (clone $base)->where('status', ApplicationStatus::Direkomendasikan)->count();
        $berFlag = (clone $base)->whereNotNull('flags')->where('flags', '!=', '[]')->count();

        return view('dashboard', [
            'total' => (clone $base)->count(),
            'perStatus' => $perStatus,
            'perKategori' => $perKategori,
            'distribusi' => $distribusi,
            'antreanVerifikasi' => $antreanVerifikasi,
            'antreanPenilaian' => $antreanPenilaian,
            'antreanSurvei' => $antreanSurvei,
            'berFlag' => $berFlag,
            'statuses' => ApplicationStatus::cases(),
            'kategoris' => KategoriPrioritas::cases(),
        ]);
    }
}
