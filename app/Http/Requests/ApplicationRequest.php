<?php

namespace App\Http\Requests;

use App\Support\ApplicationRules;
use Illuminate\Foundation\Http\FormRequest;

class ApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Izinkan input nominal dengan pemisah ribuan (mis. "1.500.000").
        foreach (['penghasilan_ayah', 'penghasilan_ibu'] as $f) {
            if ($this->filled($f)) {
                $this->merge([$f => preg_replace('/\D/', '', (string) $this->input($f))]);
            }
        }
        $this->merge(['penerima_program' => $this->boolean('penerima_program')]);
    }

    public function rules(): array
    {
        $rules = ApplicationRules::rules();

        // Dokumen wajib saat siswa mengajukan sendiri secara online;
        // opsional untuk operator (dokumen fisik diperiksa langsung).
        $wajibFile = $this->routeIs('public.store');
        $rules['file_sktm'] = [$wajibFile ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];
        $rules['file_kk'] = [$wajibFile ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'];

        // NISN tidak boleh diubah saat edit.
        if ($this->route('application') || $this->route('kode')) {
            unset($rules['nisn']);
        }

        return $rules;
    }

    public function attributes(): array
    {
        return ApplicationRules::attributes();
    }

    /** @return array{0:array,1:array} [dataSiswa, dataPengajuan] dengan path file tersimpan */
    public function payload(): array
    {
        $data = collect($this->validated())->except(['file_sktm', 'file_kk'])->all();
        [$student, $app] = ApplicationRules::split($data);

        foreach (['file_sktm', 'file_kk'] as $f) {
            if ($this->hasFile($f)) {
                $app[$f] = $this->file($f)->store('dokumen'); // disk "local" (private)
            }
        }

        return [$student, $app];
    }
}
