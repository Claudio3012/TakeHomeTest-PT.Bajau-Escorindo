<?php

namespace App\Http\Controllers;

use App\Services\CsvImporter;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    public function create()
    {
        return view('import.create', ['result' => session('import_result')]);
    }

    public function store(Request $request, CsvImporter $importer)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [], ['file' => 'file CSV']);

        $result = $importer->import($request->file('file')->getRealPath(), $request->user(), $request->boolean('dry_run'));

        return redirect()->route('import.create')->with('import_result', $result);
    }

    public function template()
    {
        $header = implode(',', CsvImporter::COLUMNS);
        $contoh = '0012345678,Budi Santoso,X-1,L,15/03/2010,"Jl. Melati No. 5, Kelapa Dua",081234567890,1800000,0,5,buruh_harian,lengkap,sewa,900,ya,474/123/SKTM/2026';

        return response("\xEF\xBB\xBF{$header}\n{$contoh}\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-import-pengajuan.csv"',
        ]);
    }
}
