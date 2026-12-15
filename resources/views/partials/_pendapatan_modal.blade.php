@if (! $isAnnualView && $activePeriode !== null)
    <div x-data="{
            open: {{ $errors->pendapatan->any() ? 'true' : 'false' }},
            openModal() {
                this.open = true;
                this.$nextTick(() => this.$refs.nominalInput?.focus());
            }
        }"
        @open-pendapatan-modal.window="openModal()"
        @keydown.escape.window="if (open) open = false"
        x-show="open"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="modal-pendapatan-title">

        {{-- Backdrop --}}
        <div x-show="open" x-transition.opacity @click="open = false"
            class="fixed inset-0 bg-stone-950/60 backdrop-blur-xs"></div>

        {{-- Dialog Box --}}
        <div x-show="open" x-transition
            class="relative z-10 w-full max-w-md rounded-2xl border border-stone-200 bg-white p-6 shadow-xl dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="inline-block rounded-md bg-forest/10 px-2 py-0.5 text-[11px] font-semibold text-forest dark:bg-lime-accent/15 dark:text-lime-accent">
                        {{ $periodeLabel }}
                    </span>
                    <h3 id="modal-pendapatan-title" class="mt-1 text-lg font-bold text-stone-900 dark:text-zinc-100">
                        {{ $pendapatanRecord !== null ? 'Ubah Plafon Pendapatan' : 'Atur Plafon Pendapatan' }}
                    </h3>
                    <p class="mt-0.5 text-xs text-stone-600 dark:text-zinc-400">
                        Saldo pendapatan akan otomatis terpotong secara dinamis setiap kali Anda menambah atau mengubah jatah pos pengeluaran.
                    </p>
                </div>

                <button type="button" @click="open = false"
                    class="rounded-lg p-1.5 text-stone-400 hover:bg-stone-100 hover:text-stone-700 dark:hover:bg-zinc-800 dark:hover:text-zinc-200"
                    aria-label="Tutup modal pendapatan">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" action="{{ route('pendapatan.upsert') }}" class="mt-4 space-y-4">
                @csrf
                <input type="hidden" name="periode" value="{{ old('periode', $activePeriode) }}">

                <div>
                    <label for="pendapatan_nominal" class="block text-xs font-semibold text-stone-700 dark:text-zinc-300">
                        Total Pendapatan / Uang Saku (Rp) <span class="text-rose-600">*</span>
                    </label>
                    <input x-ref="nominalInput"
                        id="pendapatan_nominal"
                        name="nominal"
                        type="number"
                        step="1"
                        min="1"
                        required
                        value="{{ old('nominal', $pendapatanRecord?->nominal ? (int) round((float) $pendapatanRecord->nominal) : '') }}"
                        placeholder="Contoh: 3200000"
                        class="tabular-angka mt-1.5 block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 focus:border-forest focus:outline-none focus:ring-2 focus:ring-forest/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:focus:border-lime-accent dark:focus:ring-lime-accent/20">
                    @error('nominal', 'pendapatan')
                        <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="pendapatan_catatan" class="block text-xs font-semibold text-stone-700 dark:text-zinc-300">
                        Sumber Pemasukan (Opsional)
                    </label>
                    <input id="pendapatan_catatan"
                        name="catatan"
                        type="text"
                        maxlength="150"
                        value="{{ old('catatan', $pendapatanRecord?->catatan ?? '') }}"
                        placeholder="Contoh: Kiriman Orang Tua + Beasiswa"
                        class="mt-1.5 block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 focus:border-forest focus:outline-none focus:ring-2 focus:ring-forest/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100 dark:focus:border-lime-accent dark:focus:ring-lime-accent/20">
                    @error('catatan', 'pendapatan')
                        <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="open = false"
                        class="rounded-xl border border-stone-300 bg-white px-4 py-2 text-xs font-semibold text-stone-700 hover:bg-stone-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-300 dark:hover:bg-zinc-700">
                        Batal
                    </button>
                    <button type="submit"
                        class="rounded-xl bg-forest px-4 py-2 text-xs font-semibold text-lime-accent shadow-xs hover:bg-forest/90 dark:bg-lime-accent dark:text-forest dark:hover:bg-lime-accent/90">
                        Simpan Pendapatan
                    </button>
                </div>
            </form>
        </div>
    </div>
@endif