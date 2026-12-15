<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePendapatanBulananRequest extends FormRequest
{
    /**
     * Named error bag khusus agar error modal pendapatan
     * tidak bentrok dengan modal Catat Cepat (quickSpend).
     *
     * @var string
     */
    protected $errorBag = 'pendapatan';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $catatan = $this->input('catatan');

        $this->merge([
            'periode' => trim((string) $this->input('periode', now()->format('Y-m'))),
            'catatan' => is_string($catatan) ? trim($catatan) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'periode' => ['required', 'string', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'nominal' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'catatan' => ['nullable', 'string', 'max:150'],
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
            'nominal.required' => 'Nominal pendapatan bulanan wajib diisi.',
            'nominal.numeric' => 'Nominal pendapatan harus berupa angka.',
            'nominal.gt' => 'Nominal pendapatan harus lebih besar dari 0.',
            'catatan.max' => 'Catatan sumber pendapatan maksimal 150 karakter.',
        ];
    }
}