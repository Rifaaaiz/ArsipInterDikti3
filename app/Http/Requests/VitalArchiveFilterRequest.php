<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VitalArchiveFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_arsip' => ['nullable', 'string', 'max:255'],
            'nomor_dokumen' => ['nullable', 'string', 'max:255'],
            'jenis_surat_id' => ['nullable', 'integer', 'exists:jenis_surats,id'],
            'sifat_surat_id' => ['nullable', 'integer', 'exists:sifat_surats,id'],
            'kategori' => ['nullable', 'in:digital,konvensional'],
            'tanggal_upload' => ['nullable', 'date'],
            'klasifikasi_arsip_id' => ['nullable', 'integer', 'exists:klasifikasi_arsips,id'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function filters(): array
    {
        $validated = $this->validated();

        return [
            'nama_arsip' => $validated['nama_arsip'] ?? '',
            'nomor_dokumen' => $validated['nomor_dokumen'] ?? '',
            'jenisSuratId' => $validated['jenis_surat_id'] ?? '',
            'sifatSuratId' => $validated['sifat_surat_id'] ?? '',
            'kategori' => $validated['kategori'] ?? '',
            'tanggalUpload' => $validated['tanggal_upload'] ?? '',
            'klasifikasiId' => $validated['klasifikasi_arsip_id'] ?? '',
        ];
    }
}
