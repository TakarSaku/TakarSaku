<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\MetodeBayar;
use App\Models\PosUangSaku;
use App\Services\BudgetEvaluatorService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTransaksiPosRequest extends FormRequest
{
    /**
     * Named error bag khusus agar error modal Catat Cepat
     * tidak bentrok dengan form lain di halaman yang sama.
     *
     * @var string
     */
    protected $errorBag = 'quickSpend';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $catatan = $this->input('catatan');

        $this->merge([
            'tanggal' => trim((string) $this->input('tanggal', now()->format('Y-m-d'))),
            'catatan' => is_string($catatan) ? trim($catatan) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'pos_uang_saku_id' => [
                'required',
                'integer',
                Rule::exists('pos_uang_saku', 'id')->where(fn ($q) => $q->where('user_id', $userId)),
            ],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'nominal' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
            'metode_bayar' => ['required', 'string', Rule::enum(MetodeBayar::class)],
            'catatan' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * Pastikan tanggal transaksi berada di dalam bulan periode pos yang dipilih.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $posId = (int) $this->input('pos_uang_saku_id');
                $tanggal = (string) $this->input('tanggal');

                /** @var PosUangSaku|null $pos */
                $pos = $this->user()?->posUangSaku()->find($posId);

                if ($pos !== null && substr($tanggal, 0, 7) !== $pos->periode) {
                    $label = app(BudgetEvaluatorService::class)->formatPeriodeLabel($pos->periode);
                    $validator->errors()->add(
                        'tanggal',
                        "Tanggal transaksi harus berada di dalam periode pos ({$label})."
                    );
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pos_uang_saku_id.required' => 'Pilih pos pengeluaran terlebih dahulu.',
            'pos_uang_saku_id.exists' => 'Pos pengeluaran tidak ditemukan pada akun Anda.',
            'tanggal.required' => 'Tanggal transaksi wajib diisi.',
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'nominal.required' => 'Nominal pengeluaran wajib diisi.',
            'nominal.gt' => 'Nominal pengeluaran harus lebih besar dari 0.',
            'metode_bayar.required' => 'Metode bayar wajib dipilih.',
            'catatan.max' => 'Catatan maksimal 150 karakter.',
        ];
    }
}