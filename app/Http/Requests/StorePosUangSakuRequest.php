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
        $metodeBayar = $this->input('metode_bayar');

        $this->merge([
            'periode' => trim((string) $this->input('periode', now()->format('Y-m'))),
            'nama_pos' => trim((string) $this->input('nama_pos')),
            'metode_bayar' => is_array($metodeBayar) ? array_values($metodeBayar) : [],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'periode' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'nama_pos' => ['required', 'string', 'min:3', 'max:80'],
            'kategori' => ['required', 'string', Rule::enum(KategoriPos::class)],
            'jatah_anggaran' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'terpakai' => ['required', 'numeric', 'gte:0', 'max:999999999999.99'],
            'frekuensi_transaksi' => ['required', 'integer', 'gte:0', 'max:1000000'],
            'metode_bayar' => ['required', 'array', 'min:1'],
            'metode_bayar.*' => ['required', 'string', 'distinct', Rule::enum(MetodeBayar::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'periode.required' => 'Periode bulan dan tahun wajib dipilih.',
            'periode.regex' => 'Format periode harus YYYY-MM (contoh: 2026-12).',
            'nama_pos.required' => 'Nama pos wajib diisi.',
            'nama_pos.min' => 'Nama pos minimal 3 karakter.',
            'nama_pos.max' => 'Nama pos maksimal 80 karakter.',
            'kategori.required' => 'Kategori wajib dipilih.',
            'jatah_anggaran.required' => 'Jatah anggaran wajib diisi.',
            'jatah_anggaran.gt' => 'Jatah anggaran harus lebih besar dari 0.',
            'terpakai.required' => 'Nominal terpakai wajib diisi.',
            'terpakai.gte' => 'Nominal terpakai tidak boleh bernilai negatif.',
            'frekuensi_transaksi.required' => 'Frekuensi transaksi wajib diisi.',
            'frekuensi_transaksi.integer' => 'Frekuensi transaksi harus berupa bilangan bulat.',
            'frekuensi_transaksi.gte' => 'Frekuensi transaksi minimal 0.',
            'metode_bayar.required' => 'Pilih minimal 1 metode bayar.',
            'metode_bayar.min' => 'Pilih minimal 1 metode bayar.',
            'metode_bayar.*.distinct' => 'Metode bayar tidak boleh duplikat.',
        ];
    }
}