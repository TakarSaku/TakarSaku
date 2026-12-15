<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\KategoriPos;
use App\Enums\MetodeBayar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePosUangSakuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $terpakai = $this->input('terpakai');
        $frekuensi = $this->input('frekuensi_transaksi');
        $metode = $this->input('metode_bayar');

        $this->merge([
            'periode' => trim((string) $this->input('periode', now()->format('Y-m'))),
            'nama_pos' => trim((string) $this->input('nama_pos', '')),
            'terpakai' => ($terpakai === null || trim((string) $terpakai) === '') ? 0 : $terpakai,
            'frekuensi_transaksi' => ($frekuensi === null || trim((string) $frekuensi) === '') ? 0 : $frekuensi,
            'metode_bayar' => is_array($metode) ? array_values(array_unique($metode)) : $metode,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'periode' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'nama_pos' => ['required', 'string', 'min:2', 'max:80'],
            'kategori' => ['required', 'string', Rule::in(array_column(KategoriPos::cases(), 'value'))],
            'jatah_anggaran' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'terpakai' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'frekuensi_transaksi' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'metode_bayar' => ['required', 'array', 'min:1'],
            'metode_bayar.*' => ['required', 'string', 'distinct', Rule::in(array_column(MetodeBayar::cases(), 'value'))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'periode.required' => 'Periode bulan dan tahun wajib dipilih.',
            'periode.regex' => 'Format periode harus YYYY-MM (contoh: 2027-01).',
            'nama_pos.required' => 'Nama pos pengeluaran wajib diisi.',
            'nama_pos.min' => 'Nama pos minimal 2 karakter.',
            'nama_pos.max' => 'Nama pos maksimal 80 karakter.',
            'kategori.required' => 'Kategori prioritas wajib dipilih.',
            'kategori.in' => 'Kategori yang dipilih tidak valid.',
            'jatah_anggaran.required' => 'Jatah anggaran wajib diisi.',
            'jatah_anggaran.numeric' => 'Jatah anggaran harus berupa angka.',
            'jatah_anggaran.gt' => 'Jatah anggaran harus lebih besar dari 0.',
            'terpakai.numeric' => 'Realisasi awal harus berupa angka.',
            'terpakai.min' => 'Realisasi awal tidak boleh bernilai negatif.',
            'frekuensi_transaksi.integer' => 'Frekuensi awal harus berupa bilangan bulat.',
            'frekuensi_transaksi.min' => 'Frekuensi awal tidak boleh bernilai negatif.',
            'metode_bayar.required' => 'Pilih minimal satu metode pembayaran.',
            'metode_bayar.min' => 'Pilih minimal satu metode pembayaran.',
            'metode_bayar.*.in' => 'Metode pembayaran yang dipilih tidak valid.',
        ];
    }
}