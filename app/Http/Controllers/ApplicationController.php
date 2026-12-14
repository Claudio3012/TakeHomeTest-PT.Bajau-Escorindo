<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Enums\KategoriPrioritas;
use App\Http\Requests\ApplicationRequest;
use App\Models\Application;
use App\Services\ApplicationWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function __construct(private ApplicationWorkflow $workflow) {}

    public function index(Request $request)
    {
        $applications = $this->filtered($request)->paginate(25)->withQueryString();

        return view('applications.index', [
            'applications' => $applications,
            'statuses' => ApplicationStatus::options(),
            'kategoris' => KategoriPrioritas::options(),
        ]);
    }

    /** Ekspor daftar (sesuai filter aktif) ke CSV, mis. daftar siswa untuk tim survei. */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request);
        $filename = 'pengajuan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Peringkat', 'Kode', 'NISN', 'Nama', 'Kelas', 'Alamat', 'No HP', 'Penghasilan/kapita', 'Skor', 'Kategori', 'Status', 'Catatan sistem']);
            $i = 0;
            $query->chunk(500, function ($rows) use ($out, &$i) {
                foreach ($rows as $a) {
                    fputcsv($out, [
                        ++$i, $a->kode, $a->student->nisn, $a->student->nama, $a->student->kelas,
                        $a->student->alamat, $a->student->no_hp, $a->penghasilanPerKapita(), $a->skor,
                        $a->kategori?->label(), $a->status->label(),
                        implode(' | ', array_column($a->flags ?? [], 'pesan')),
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Application $application)
    {
        $application->load(['student', 'logs.user', 'verifier', 'assessor']);

        return view('applications.show', ['application' => $application]);
    }

    public function create()
    {
        return view('applications.form', ['application' => null]);
    }

    public function store(ApplicationRequest $request)
    {
        [$student, $data] = $request->payload();
        $app = $this->workflow->submit($student, $data, 'operator', $request->user());

        return redirect()->route('applications.show', $app)->with('success', "Pengajuan {$app->kode} tersimpan dengan skor {$app->skor}.");
    }

    public function edit(Application $application)
    {
        abort_unless($application->status->isEditable(), 403, 'Pengajuan sudah dinilai dan tidak dapat diubah.');

        return view('applications.form', ['application' => $application->load('student')]);
    }

    public function update(ApplicationRequest $request, Application $application)
    {
        [$student, $data] = $request->payload();
        $this->workflow->updateData($application, $student, $data, $request->user());

        return redirect()->route('applications.show', $application)->with('success', 'Data diperbarui dan skor dihitung ulang.');
    }

    public function verify(Request $request, Application $application)
    {
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['valid', 'perbaikan'])],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['keputusan'] === 'valid') {
            $this->workflow->verify($application, $request->user(), $data['catatan'] ?? null);
            $msg = 'Pengajuan terverifikasi dan diteruskan ke asesor.';
        } else {
            $this->workflow->requestRevision($application, $request->user(), $data['catatan'] ?? '');
            $msg = 'Pengajuan dikembalikan ke siswa untuk diperbaiki.';
        }

        return $this->next($application, $msg, ApplicationStatus::Diajukan);
    }

    public function assess(Request $request, Application $application)
    {
        $data = $request->validate([
            'keputusan' => ['required', Rule::in(['rekomendasi', 'tolak'])],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->workflow->assess($application, $request->user(), $data['keputusan'] === 'rekomendasi', $data['catatan'] ?? null);

        return $this->next($application, 'Penilaian asesor tersimpan.', ApplicationStatus::Terverifikasi);
    }

    public function survey(Request $request, Application $application)
    {
        $data = $request->validate([
            'hasil' => ['required', Rule::in(['layak', 'tidak_layak'])],
            'tanggal_survei' => ['required', 'date', 'before_or_equal:today'],
            'catatan' => ['required', 'string', 'max:2000'],
        ]);

        $this->workflow->recordSurvey($application, $request->user(), $data['hasil'] === 'layak', $data['tanggal_survei'], $data['catatan']);

        return $this->next($application, 'Hasil survei tersimpan. Keputusan akhir: '.$application->status->label().'.', ApplicationStatus::Direkomendasikan);
    }

    public function document(Application $application, string $jenis)
    {
        abort_unless(in_array($jenis, ['sktm', 'kk'], true), 404);
        $path = $application->{"file_{$jenis}"};
        abort_unless($path && Storage::disk('local')->exists($path), 404, 'Dokumen tidak tersedia.');

        return Storage::disk('local')->response($path);
    }

    /**
     * Setelah aksi, langsung buka pengajuan berikutnya di antrean yang sama
     * (urut skor tertinggi) agar petugas bisa bekerja beruntun.
     */
    private function next(Application $current, string $msg, ApplicationStatus $queue)
    {
        $next = Application::periode()->where('status', $queue)->whereKeyNot($current->id)
            ->orderByDesc('skor')->orderBy('id')->first();

        $target = request()->boolean('lanjut') && $next ? $next : $current;

        return redirect()->route('applications.show', $target)->with('success', $msg);
    }

    private function filtered(Request $request): Builder
    {
        $q = Application::query()->periode()->with('student');

        if ($s = trim((string) $request->input('q'))) {
            $q->where(fn ($w) => $w->where('kode', 'like', "%{$s}%")
                ->orWhereHas('student', fn ($st) => $st->where('nama', 'like', "%{$s}%")->orWhere('nisn', 'like', "%{$s}%")));
        }
        if ($status = $request->input('status')) {
            $q->where('status', $status);
        }
        if ($kategori = $request->input('kategori')) {
            $q->where('kategori', $kategori);
        }
        if ($request->input('flag') === '1') {
            $q->whereNotNull('flags')->where('flags', '!=', '[]');
        } elseif ($request->input('flag') === '0') {
            $q->where(fn ($w) => $w->whereNull('flags')->orWhere('flags', '[]'));
        }

        match ($request->input('sort', 'skor')) {
            'terbaru' => $q->latest('id'),
            'nama' => $q->orderBy(\App\Models\Student::select('nama')->whereColumn('students.id', 'applications.student_id')),
            default => $q->orderByDesc('skor')->orderBy('id'),
        };

        return $q;
    }
}
