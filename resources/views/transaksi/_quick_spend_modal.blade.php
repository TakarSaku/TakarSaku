@php
    $hasErrors = $errors->quickSpend->any();
    $todayIso = now()->format('Y-m-d');
    $currentYm = now()->format('Y-m');

    $posMeta = [];
    foreach ($posOptions as $p) {
        $boundsStart = $p->periode . '-01';
        $boundsEnd = \Carbon\Carbon::createFromFormat('Y-m', $p->periode)->endOfMonth()->format('Y-m-d');
        $defaultDate = $p->periode === $currentYm ? $todayIso : $boundsStart;
        $defaultMetode = is_array($p->metode_bayar) && count($p->metode_bayar) > 0
            ? $p->metode_bayar[0]
            : \App\Enums\MetodeBayar::Qris->value;

        $posMeta[(string) $p->id] = [
            'id' => (string) $p->id,
            'kode' => $p->kode,
            'nama' => $p->nama_pos,
            'periode' => $p->periode,
            'min' => $boundsStart,
            'max' => $boundsEnd,
            'defaultDate' => $defaultDate,
            'defaultMetode' => $defaultMetode,
        ];
    }

    $firstPosId = array_key_first($posMeta) ?? '';
    $oldPosId = (string) old('pos_uang_saku_id', $firstPosId);
    $oldDate = (string) old('tanggal', $posMeta[$oldPosId]['defaultDate'] ?? $todayIso);
    $oldMetode = (string) old('metode_bayar', $posMeta[$oldPosId]['defaultMetode'] ?? \App\Enums\MetodeBayar::Qris->value);
@endphp

<div
    x-data="{
        open: {{ $hasErrors ? 'true' : 'false' }},
        locked: false,
        posMeta: @js($posMeta),
        posId: @js($oldPosId),
        tanggal: @js($oldDate),
        nominal: @js((string) old('nominal', '')),
        metode: @js($oldMetode),
        catatan: @js((string) old('catatan', '')),

        get activePos() {
            return this.posMeta[this.posId] ?? null;
        },
        openModal(detail = {}) {
            if (detail.posId && this.posMeta[String(detail.posId)]) {
                this.posId = String(detail.posId);
                this.locked = Boolean(detail.locked);
            } else {
                this.locked = false;
                if (!this.posMeta[this.posId]) {
                    this.posId = Object.keys(this.posMeta)[0] ?? '';
                }
            }

            this.syncPosDefaults();
            this.nominal = '';
            this.catatan = '';
            this.open = true;
            this.$nextTick(() => this.$refs.nominalInput?.focus());
        },
        syncPosDefaults() {
            const p = this.activePos;
            if (!p) return;
            if (this.tanggal < p.min || this.tanggal > p.max) {
                this.tanggal = p.defaultDate;
            }
            this.metode = p.defaultMetode;
        }
    }"
    @open-quick-spend.window="openModal($event.detail ?? {})"
    @keydown.escape.window="open = false"
    x-cloak
    x-show="open"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
    role="dialog"
    aria-modal="true"
    aria-labelledby="quick-spend-title"
>
    {{-- Backdrop --}}
    <div
        x-show="open"
        x-transition:enter="transition-opacity ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="open = false"
        class="fixed inset-0 bg-black/55 backdrop-blur-[1px]"
        aria-hidden="true"
    ></div>

    {{-- Dialog --}}
    <div
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="relative w-full max-w-md rounded-2xl bg-white dark:bg-surface-dark-card border border-neutral-200 dark:border-neutral-800 p-6 shadow-xl"
    >
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-neutral-200/80 dark:border-neutral-800">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-forest dark:text-lime-accent">
                    Catat Pengeluaran Cepat
                </p>
                <h2 id="quick-spend-title" class="mt-0.5 text-lg font-bold text-neutral-900 dark:text-neutral-100">
                    Tambah Realisasi Transaksi
                </h2>
            </div>
            <button
                type="button"
                @click="open = false"
                class="p-1.5 rounded-lg text-neutral-400 hover:text-neutral-700 dark:hover:text-neutral-200 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition cursor-pointer"
                aria-label="Tutup modal"
            >
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M18 6 6 18" />
                    <path d="m6 6 12 12" />
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('transaksi.store') }}" class="mt-4 space-y-4">
            @csrf

            {{-- Pilihan Pos Pengeluaran --}}
            <div>
                <label for="qs-pos" class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-1.5">
                    Pos Pengeluaran <span class="text-rose-500">*</span>
                </label>

                <template x-if="locked && activePos">
                    <div class="px-3.5 py-2.5 rounded-xl bg-forest text-white flex items-center justify-between gap-2 text-xs">
                        <span class="font-semibold truncate" x-text="activePos.nama"></span>
                        <span class="px-2 py-0.5 rounded bg-white/15 font-mono font-semibold text-lime-accent shrink-0" x-text="activePos.kode"></span>
                        <input type="hidden" name="pos_uang_saku_id" :value="posId">
                    </div>
                </template>

                <template x-if="!locked">
                    <select
                        id="qs-pos"
                        name="pos_uang_saku_id"
                        x-model="posId"
                        @change="syncPosDefaults()"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-white dark:bg-surface-dark border @if($errors->quickSpend->has('pos_uang_saku_id')) border-rose-500 @else border-neutral-200 dark:border-neutral-700 @endif focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                    >
                        @foreach ($posOptions as $p)
                            <option value="{{ $p->id }}">{{ $p->kode }} — {{ $p->nama_pos }}</option>
                        @endforeach
                    </select>
                </template>

                @if ($errors->quickSpend->has('pos_uang_saku_id'))
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $errors->quickSpend->first('pos_uang_saku_id') }}</p>
                @endif
            </div>

            {{-- Nominal & Tanggal --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                <div>
                    <label for="qs-nominal" class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-1.5">
                        Nominal (Rp) <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="qs-nominal"
                        x-ref="nominalInput"
                        type="number"
                        step="any"
                        min="1"
                        name="nominal"
                        x-model="nominal"
                        required
                        placeholder="25000"
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm tabular-angka bg-white dark:bg-surface-dark border @if($errors->quickSpend->has('nominal')) border-rose-500 @else border-neutral-200 dark:border-neutral-700 @endif focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                    >
                    @if ($errors->quickSpend->has('nominal'))
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $errors->quickSpend->first('nominal') }}</p>
                    @endif
                </div>

                <div>
                    <label for="qs-tanggal" class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-1.5">
                        Tanggal <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="qs-tanggal"
                        type="date"
                        name="tanggal"
                        x-model="tanggal"
                        :min="activePos ? activePos.min : null"
                        :max="activePos ? activePos.max : null"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm font-mono bg-white dark:bg-surface-dark border @if($errors->quickSpend->has('tanggal')) border-rose-500 @else border-neutral-200 dark:border-neutral-700 @endif focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                    >
                    @if ($errors->quickSpend->has('tanggal'))
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $errors->quickSpend->first('tanggal') }}</p>
                    @endif
                </div>
            </div>

            {{-- Metode Bayar --}}
            <fieldset>
                <legend class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-2">
                    Metode Pembayaran <span class="text-rose-500">*</span>
                </legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach ($metodeList as $metode)
                        <label
                            :class="metode === @js($metode->value)
                                ? 'bg-forest/8 dark:bg-lime-accent/10 border-forest dark:border-lime-accent text-forest dark:text-lime-accent'
                                : 'bg-neutral-100/90 dark:bg-surface-dark border-transparent text-neutral-700 dark:text-neutral-300'"
                            class="flex items-center gap-2 px-3 py-2 rounded-xl border text-xs font-medium cursor-pointer transition select-none"
                        >
                            <input
                                type="radio"
                                name="metode_bayar"
                                value="{{ $metode->value }}"
                                x-model="metode"
                                class="text-forest focus:ring-forest"
                            >
                            <span>{{ $metode->value }}</span>
                        </label>
                    @endforeach
                </div>
                @if ($errors->quickSpend->has('metode_bayar'))
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $errors->quickSpend->first('metode_bayar') }}</p>
                @endif
            </fieldset>

            {{-- Catatan Opsional --}}
            <div>
                <label for="qs-catatan" class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-1.5">
                    Catatan <span class="font-normal text-neutral-400">(opsional)</span>
                </label>
                <input
                    id="qs-catatan"
                    type="text"
                    name="catatan"
                    x-model="catatan"
                    maxlength="150"
                    placeholder="Contoh: Makan siang kantin teknik"
                    class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-white dark:bg-surface-dark border @if($errors->quickSpend->has('catatan')) border-rose-500 @else border-neutral-200 dark:border-neutral-700 @endif focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                >
                @if ($errors->quickSpend->has('catatan'))
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $errors->quickSpend->first('catatan') }}</p>
                @endif
            </div>

            <div class="pt-3 border-t border-neutral-200/80 dark:border-neutral-800 flex items-center justify-end gap-2.5">
                <button
                    type="button"
                    @click="open = false"
                    class="px-4 py-2.5 rounded-xl text-xs font-semibold border border-neutral-200 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition cursor-pointer"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-forest text-white hover:bg-forest-light transition cursor-pointer"
                >
                    Simpan Pengeluaran
                </button>
            </div>
        </form>
    </div>
</div>