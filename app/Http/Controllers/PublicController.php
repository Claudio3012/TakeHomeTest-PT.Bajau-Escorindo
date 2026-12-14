<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\ApplicationRequest;
use App\Models\Application;
use App\Services\ApplicationWorkflow;
use Illuminate\Http\Request;

/** Halaman untuk siswa/orang tua: pengajuan online, cek status, perbaikan data. */
class PublicController extends Controller
{
    public function __construct(private ApplicationWorkflow $workflow) {}

    public function home()
    {
        return view('public.home');
    }

    public function create()
    {
        return view('public.create', ['application' => null]);
    }

    public function store(ApplicationRequest $request)
    {
        [$student, $data] = $request->payload();
        $app = $this->workflow->submit($student, $data, 'online');

        session()->put('akses_kode', $app->kode);

        return redirect()->route('public.status.show', $app->kode)
            ->with('success', 'Pengajuan berhasil dikirim. Simpan kode registrasi Anda: '.$app->kode);
    }

    public function statusForm()
    {
        return view('public.status-form');
    }

    public function statusCheck(Request $request)
    {
        $data = $request->validate([
            'nisn' => ['required', 'digits:10'],
            'kode' => ['required', 'string', 'max:12'],
        ]);

        $app = Application::where('kode', strtoupper(trim($data['kode'])))
            ->whereHas('student', fn ($q) => $q->where('nisn', $data['nisn']))
            ->first();

        if (! $app) {
            return back()->withInput()->with('error', 'Data tidak ditemukan. Periksa kembali NISN dan kode registrasi.');
        }

        session()->put('akses_kode', $app->kode);

        return redirect()->route('public.status.show', $app->kode);
    }

    public function statusShow(string $kode)
    {
        $app = $this->authorizedApp($kode);

        return view('public.status', ['application' => $app]);
    }

    public function edit(string $kode)
    {
        $app = $this->authorizedApp($kode, mustNeedRevision: true);

        return view('public.create', ['application' => $app]);
    }

    public function update(ApplicationRequest $request, string $kode)
    {
        $app = $this->authorizedApp($kode, mustNeedRevision: true);
        [$student, $data] = $request->payload();
        $this->workflow->updateData($app, $student, $data);

        return redirect()->route('public.status.show', $app->kode)
            ->with('success', 'Perbaikan data terkirim dan akan diverifikasi ulang oleh operator.');
    }

    /** Siswa hanya boleh melihat pengajuan yang kodenya sudah dicocokkan dengan NISN di sesi ini. */
    private function authorizedApp(string $kode, bool $mustNeedRevision = false): Application
    {
        abort_unless(session('akses_kode') === $kode, 403, 'Silakan cek status dengan NISN dan kode registrasi terlebih dahulu.');

        $app = Application::with('student')->where('kode', $kode)->firstOrFail();
        abort_if($mustNeedRevision && $app->status !== ApplicationStatus::PerluPerbaikan, 403, 'Pengajuan ini tidak dalam status perlu perbaikan.');

        return $app;
    }
}
