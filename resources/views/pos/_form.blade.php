@php
    $isEdit = isset($pos) && $pos !== null;
    $selectedPeriode = (string) old('periode', $isEdit ? $pos->periode : ($activePeriode ?? now()->format('Y-m')));
    [$initTahun, $initBulan] = explode('-', $selectedPeriode);

    $defaultKategori = $isEdit ? $pos->kategori->value : \App\Enums\KategoriPos::KebutuhanPokok->value;
    $selectedKategori = (string) old('kategori', $defaultKategori);

    $selectedMetode = old('metode_bayar', $isEdit ? ($pos->metode_bayar ?? []) : ['QRIS']);
    if (! is_array($selectedMetode)) {
        $selectedMetode = [];
    }

    $initNamaPos = (string) old('nama_pos', $isEdit ? $pos->nama_pos : '');
    $initJatah = old('jatah_anggaran', $isEdit ? (int) round((float) $pos->jatah_anggaran) : '');
    // Saat membuat pos baru (planning), biarkan kosong agar placeholder "0" tampil bersih
    $initTerpakai = old('terpakai', $isEdit ? (int) round((float) $pos->terpakai) : '');
    $initFrekuensi = old('frekuensi_transaksi', $isEdit ? (int) $pos->frekuensi_transaksi : '');

    $pendapatanNominal = $ringkasanAktif['pendapatan_nominal'] ?? null;
    $totalJatahSaatIni = (float) ($ringkasanAktif['total_jatah'] ?? 0);
    $baseOtherJatah = $isEdit
        ? max(0.0, round($totalJatahSaatIni - (float) $pos->jatah_anggaran, 2))
        : $totalJatahSaatIni;

    $buttonText = $submitLabel ?? ($isEdit ? 'Perbarui Pos Pengeluaran' : 'Simpan Pos Pengeluaran');
@endphp

<div x-data="{
        tahun: @js($initTahun),
        bulan: @js($initBulan),
        kategori: @js($selectedKategori),
        namaPos: @js($initNamaPos),
        jatah: @js($initJatah),
        terpakai: @js($initTerpakai),
        frekuensi: @js($initFrekuensi),
        isEdit: @js($isEdit),
        originalKode: @js($isEdit ? $pos->kode : ''),
        originalKategori: @js($isEdit ? $pos->kategori->value : ''),
        originalPeriode: @js($isEdit ? $pos->periode : ''),
        nextCodes: @js($nextCodesByCategory),
        activeSummaryPeriode: @js($ringkasanAktif['periode'] ?? $selectedPeriode),
        pendapatanNominal: @js($pendapatanNominal),
        baseOtherJatah: @js($baseOtherJatah),

        get periodeValue() {
            return `${this.tahun}-${this.bulan}`;
        },
        get displayKode() {
            if (this.isEdit && this.kategori === this.originalKategori && this.periodeValue === this.originalPeriode) {
                return this.originalKode;
            }
            return this.nextCodes[this.kategori] ?? 'POK-01';
        },
        get jatahNum() {
            const val = parseFloat(this.jatah);
            return Number.isFinite(val) && val > 0 ? val : 0;
        },
        get terpakaiNum() {
            const val = parseFloat(this.terpakai);
            return Number.isFinite(val) && val >= 0 ? val : 0;
        },
        get sisaKotor() {
            return this.jatahNum - this.terpakaiNum;
        },
        get persenSerapan() {
            if (this.jatahNum <= 0) return 0;
            return Math.round((this.terpakaiNum / this.jatahNum) * 1000) / 10;
        },
        get statusLabel() {
            if (this.persenSerapan > 100) return 'Overbudget';
            if (this.persenSerapan >= 80) return 'Waspada';
            return 'Aman';
        },
        get hasPendapatan() {
            return this.pendapatanNominal !== null && this.periodeValue === this.activeSummaryPeriode;
        },
        get projectedTotalJatah() {
            return this.baseOtherJatah + this.jatahNum;
        },
        get sisaSaldoPendapatan() {
            if (!this.hasPendapatan) return 0;
            return Number(this.pendapatanNominal) - this.projectedTotalJatah;
        },
        get isOverAllocated() {
            return this.hasPendapatan && this.sisaSaldoPendapatan < 0;
        },
        get persenAlokasiPendapatan() {
            if (!this.hasPendapatan || Number(this.pendapatanNominal) <= 0) return 0;
            return Math.round((this.projectedTotalJatah / Number(this.pendapatanNominal)) * 1000) / 10;
        },
        formatRupiah(num) {
            const abs = Math.round(Math.abs(num));
            const formatted = new Intl.NumberFormat('id-ID').format(abs);
            return (num < 0 ? '-Rp ' : 'Rp ') + formatted;
        }
    }"
    class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-12">

    {{-- Kolom Kiri: Form Input --}}
    <form method="POST"
        action="{{ $action }}"
        class="space-y-5 rounded-2xl bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 p-6 lg:col-span-7">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <input type="hidden" name="periode" :value="periodeValue">

        {{-- Baris 1: Kategori & Periode --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="sm:col-span-1">
                <label for="kategori" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Kategori Prioritas <span class="text-rose-600">*</span>
                </label>
                <select id="kategori" name="kategori" x-model="kategori"
                    class="mt-1.5 block w-full rounded-xl bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 px-3 py-2.5 text-sm text-neutral-900 dark:text-neutral-100 focus:border-forest dark:focus:border-lime-accent focus:outline-none">
                    @foreach ($kategoriList as $kat)
                        <option value="{{ $kat->value }}" @selected($selectedKategori === $kat->value)>
                            {{ $kat->prefixKode() }} — {{ $kat->value }}
                        </option>
                    @endforeach
                </select>
                @error('kategori')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="periode_bulan" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Bulan Periode <span class="text-rose-600">*</span>
                </label>
                <select id="periode_bulan" x-model="bulan"
                    class="mt-1.5 block w-full rounded-xl bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 px-3 py-2.5 text-sm text-neutral-900 dark:text-neutral-100 focus:border-forest dark:focus:border-lime-accent focus:outline-none">
                    @foreach ($bulanOptions as $num => $label)
                        <option value="{{ $num }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="periode_tahun" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Tahun Periode <span class="text-rose-600">*</span>
                </label>
                <select id="periode_tahun" x-model="tahun"
                    class="tabular-angka mt-1.5 block w-full rounded-xl bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 px-3 py-2.5 text-sm text-neutral-900 dark:text-neutral-100 focus:border-forest dark:focus:border-lime-accent focus:outline-none">
                    @foreach ($tahunOptions as $yr)
                        <option value="{{ $yr }}">{{ $yr }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @error('periode')
            <p class="-mt-3 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
        @enderror

        {{-- Baris 2: Nama Pos --}}
        <div>
            <label for="nama_pos" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                Nama Pos Pengeluaran <span class="text-rose-600">*</span>
            </label>
            <input id="nama_pos" name="nama_pos" type="text" maxlength="80" required
                x-model="namaPos"
                value="{{ $initNamaPos }}"
                placeholder="Contoh: Makan Harian & Lauk Kos"
                class="mt-1.5 block w-full rounded-xl bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 px-3.5 py-2.5 text-sm text-neutral-900 dark:text-neutral-100 focus:border-forest dark:focus:border-lime-accent focus:outline-none">
            @error('nama_pos')
                <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </div>

        {{-- Baris 3: Jatah Anggaran (Wajib), Terpakai & Frekuensi (Opsional) --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div>
                <label for="jatah_anggaran" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Jatah Anggaran (Rp) <span class="text-rose-600">*</span>
                </label>
                <input id="jatah_anggaran" name="jatah_anggaran" type="number" step="1" min="1" required
                    x-model="jatah"
                    value="{{ $initJatah }}"
                    placeholder="750000"
                    class="tabular-angka mt-1.5 block w-full rounded-xl bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 px-3.5 py-2.5 text-sm text-neutral-900 dark:text-neutral-100 focus:border-forest dark:focus:border-lime-accent focus:outline-none">
                @error('jatah_anggaran')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="terpakai" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Realisasi Awal (Rp) <span class="font-normal text-neutral-400">(Opsional)</span>
                </label>
                <input id="terpakai" name="terpakai" type="number" step="1" min="0"
                    x-model="terpakai"
                    value="{{ $initTerpakai }}"
                    placeholder="0"
                    class="tabular-angka mt-1.5 block w-full rounded-xl bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 px-3.5 py-2.5 text-sm text-neutral-900 dark:text-neutral-100 focus:border-forest dark:focus:border-lime-accent focus:outline-none">
                @error('terpakai')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="frekuensi_transaksi" class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                    Frekuensi Awal <span class="font-normal text-neutral-400">(Opsional)</span>
                </label>
                <input id="frekuensi_transaksi" name="frekuensi_transaksi" type="number" step="1" min="0"
                    x-model="frekuensi"
                    value="{{ $initFrekuensi }}"
                    placeholder="0"
                    class="tabular-angka mt-1.5 block w-full rounded-xl bg-surface-light dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 px-3.5 py-2.5 text-sm text-neutral-900 dark:text-neutral-100 focus:border-forest dark:focus:border-lime-accent focus:outline-none">
                @error('frekuensi_transaksi')
                    <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>
        </div>
        <p class="-mt-2 text-[11px] text-neutral-500 dark:text-neutral-400">
            Kosongkan <strong>Realisasi Awal</strong> &amp; <strong>Frekuensi Awal</strong> jika sedang merencanakan anggaran baru (otomatis disimpan sebagai 0 dan bertambah saat Anda menggunakan <strong>Catat Cepat</strong>).
        </p>

        {{-- Baris 4: Checkbox Array Metode Bayar --}}
        <fieldset>
            <legend class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300">
                Metode Pembayaran yang Digunakan <span class="text-rose-600">*</span>
            </legend>
            <div class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                @foreach ($metodeList as $metode)
                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-neutral-200 dark:border-neutral-700 bg-surface-light dark:bg-surface-dark px-3 py-2 text-xs font-medium text-neutral-800 dark:text-neutral-200 transition hover:border-forest/40 dark:hover:border-lime-accent/40">
                        <input type="checkbox" name="metode_bayar[]" value="{{ $metode->value }}"
                            @checked(in_array($metode->value, $selectedMetode, true))
                            class="h-4 w-4 rounded border-neutral-300 text-forest focus:ring-forest dark:border-neutral-600 dark:bg-neutral-800">
                        <span>{{ $metode->value }}</span>
                    </label>
                @endforeach
            </div>
            @error('metode_bayar')
                <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
            @error('metode_bayar.*')
                <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror
        </fieldset>

        {{-- Tombol Submit & Batal --}}
        <div class="flex flex-wrap items-center justify-end gap-2.5 border-t border-neutral-100 dark:border-neutral-800 pt-4">
            <a href="{{ route('dashboard', ['tab' => 'rincian', 'tahun' => $initTahun, 'bulan' => $initBulan]) }}"
                class="rounded-xl border border-neutral-200 dark:border-neutral-700 px-4 py-2.5 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition hover:bg-neutral-100 dark:hover:bg-neutral-800">
                Batal
            </a>
            <button type="submit"
                class="rounded-xl bg-forest px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-forest-light cursor-pointer">
                {{ $buttonText }}
            </button>
        </div>
    </form>

    {{-- Kolom Kanan: Live Preview (Virtual Budget Card) & Dampak Pemotongan Saldo Pendapatan --}}
    <aside class="space-y-4 lg:col-span-5" aria-label="Pratinjau langsung pos anggaran">
        <div class="relative overflow-hidden rounded-2xl bg-forest text-white p-5 sm:p-6 ring-1 ring-inset ring-white/10 shadow-sm">
            {{-- Ornamen Geometris Subtil (DNA Visual Halaman Login) --}}
            <div class="pointer-events-none select-none absolute inset-0 overflow-hidden" aria-hidden="true">
                <div class="absolute right-10 -top-8 w-36 h-24 rounded-2xl border border-white/[0.07] bg-white/[0.02] -rotate-6"></div>
                <div class="absolute -right-8 -bottom-12 w-40 h-40 rounded-full bg-lime-accent/[0.11]"></div>
                <div class="absolute right-2 -bottom-16 w-32 h-32 rounded-full border border-lime-accent/20"></div>
            </div>

            <div class="relative z-10 flex items-center justify-between gap-3">
                <div class="inline-flex items-center gap-2">
                    <span class="w-6 h-4 rounded-[4px] bg-lime-accent/90 shrink-0" aria-hidden="true"></span>
                    <span class="text-[11px] font-semibold uppercase tracking-[0.08em] text-white/70">
                        Live Preview Pos
                    </span>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="inline-flex items-center" aria-hidden="true">
                        <span class="w-3.5 h-3.5 rounded-full bg-lime-accent/90"></span>
                        <span class="-ml-1.5 w-3.5 h-3.5 rounded-full bg-white/30"></span>
                    </span>
                    <span class="rounded-lg bg-white/12 border border-white/15 backdrop-blur-xs px-2.5 py-0.5 font-mono text-xs font-bold text-lime-accent" x-text="displayKode"></span>
                </div>
            </div>

            <div class="relative z-10 mt-4">
                <h2 class="text-lg font-bold tracking-tight text-white truncate"
                    x-text="namaPos.trim() !== '' ? namaPos : 'Nama Pos Pengeluaran'"></h2>
                <p class="mt-0.5 text-xs text-white/70" x-text="`${kategori} • Periode ${periodeValue}`"></p>
            </div>

            <div class="relative z-10 mt-4 grid grid-cols-2 gap-3 rounded-xl bg-white/[0.06] border border-white/12 p-3.5 backdrop-blur-xs">
                <div>
                    <p class="text-[11px] text-white/65">Jatah Anggaran</p>
                    <p class="tabular-angka mt-0.5 text-sm sm:text-base font-bold text-white" x-text="formatRupiah(jatahNum)"></p>
                </div>
                <div>
                    <p class="text-[11px] text-white/65">Sisa Kotor Pos</p>
                    <p class="tabular-angka mt-0.5 text-sm sm:text-base font-bold"
                        :class="sisaKotor < 0 ? 'text-rose-300' : 'text-lime-accent'"
                        x-text="formatRupiah(sisaKotor)"></p>
                </div>
            </div>

            <div class="relative z-10 mt-4">
                <div class="flex items-center justify-between text-xs">
                    <span class="text-white/75">Serapan Realisasi</span>
                    <span class="tabular-angka font-bold"
                        :class="persenSerapan > 100 ? 'text-rose-300' : (persenSerapan >= 80 ? 'text-amber-300' : 'text-lime-accent')"
                        x-text="`${persenSerapan}% (${statusLabel})`"></span>
                </div>
                <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-white/15">
                    <div class="h-full rounded-full transition-all duration-200"
                        :class="persenSerapan > 100 ? 'bg-rose-400' : (persenSerapan >= 80 ? 'bg-amber-300' : 'bg-lime-accent')"
                        :style="`width: ${Math.min(100, persenSerapan)}%;`"></div>
                </div>
            </div>
        </div>

        {{-- Kartu Simulasi Pemotongan Saldo Pendapatan Bulanan --}}
        <div class="rounded-2xl border p-5 transition-colors"
            :class="isOverAllocated
                ? 'border-rose-300 bg-rose-50/70 dark:border-rose-800/80 dark:bg-rose-950/30'
                : 'border-emerald-200/80 bg-emerald-50/50 dark:border-emerald-900/60 dark:bg-emerald-950/20'">
            <div class="flex items-center justify-between">
                <span class="text-[11px] font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">
                    Dampak ke Saldo Pendapatan
                </span>
                <template x-if="hasPendapatan">
                    <span class="tabular-angka rounded-full px-2 py-0.5 text-[11px] font-semibold"
                        :class="isOverAllocated
                            ? 'bg-rose-100 text-rose-700 dark:bg-rose-900/60 dark:text-rose-300'
                            : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60 dark:text-emerald-300'"
                        x-text="`${persenAlokasiPendapatan}% teralokasi`"></span>
                </template>
            </div>

            <template x-if="hasPendapatan">
                <div class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between text-neutral-600 dark:text-neutral-400">
                        <span>Plafon Pendapatan ({{ $ringkasanAktif['periode_label'] }})</span>
                        <span class="tabular-angka font-semibold text-neutral-900 dark:text-neutral-100" x-text="formatRupiah(Number(pendapatanNominal))"></span>
                    </div>
                    <div class="flex justify-between text-neutral-600 dark:text-neutral-400">
                        <span>Total Jatah Setelah Pos Ini</span>
                        <span class="tabular-angka font-semibold text-neutral-900 dark:text-neutral-100" x-text="formatRupiah(projectedTotalJatah)"></span>
                    </div>
                    <div class="flex items-center justify-between border-t border-neutral-200/80 dark:border-neutral-700/80 pt-2">
                        <span class="font-semibold text-neutral-800 dark:text-neutral-200"
                            x-text="isOverAllocated ? 'Melebihi Pendapatan (Soft Warning)' : 'Sisa Saldo Belum Dialokasikan'"></span>
                        <span class="tabular-angka text-sm font-bold"
                            :class="isOverAllocated ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400'"
                            x-text="formatRupiah(sisaSaldoPendapatan)"></span>
                    </div>
                    <p x-show="isOverAllocated" class="pt-1 text-[11px] leading-relaxed text-rose-700 dark:text-rose-300">
                        Total perencanaan pos melampaui plafon pendapatan bulan ini. Anda tetap dapat menyimpan rencana ini, lalu menyesuaikan pos lain atau menambah plafon pendapatan di Dashboard.
                    </p>
                </div>
            </template>

            <template x-if="!hasPendapatan">
                <p class="mt-2 text-xs leading-relaxed text-neutral-600 dark:text-neutral-400">
                    Plafon pendapatan untuk periode terpilih belum diatur. Anda tetap dapat menyimpan pos ini dan mengatur plafon pendapatan kapan saja melalui Dashboard Ringkasan.
                </p>
            </template>
        </div>
    </aside>
</div>