@php
    $isEdit = isset($pos);
    $initialPeriode = old('periode', $isEdit ? $pos->periode : ($activePeriode ?? now()->format('Y-m')));
    [$initialTahun, $initialBulan] = explode('-', $initialPeriode);

    $initialNama = old('nama_pos', $isEdit ? $pos->nama_pos : '');
    $initialKategori = old('kategori', $isEdit ? $pos->kategori->value : '');
    $initialJatah = old('jatah_anggaran', $isEdit ? (float) $pos->jatah_anggaran : '');
    $initialTerpakai = old('terpakai', $isEdit ? (float) $pos->terpakai : 0);
    $initialFrekuensi = old('frekuensi_transaksi', $isEdit ? $pos->frekuensi_transaksi : 1);
    $initialMetode = old('metode_bayar', $isEdit ? ($pos->metode_bayar ?? []) : []);
    if (! is_array($initialMetode)) {
        $initialMetode = [];
    }

    $prefixMap = [];
    foreach ($kategoriList as $kat) {
        $prefixMap[$kat->value] = $kat->prefixKode();
    }

    $rp = static function (float|int|string $value): string {
        $num = (float) $value;
        $decimals = fmod(abs($num), 1.0) > 0.001 ? 2 : 0;

        return ($num < 0 ? '-Rp ' : 'Rp ') . number_format(abs($num), $decimals, ',', '.');
    };
@endphp

<div
    x-data="{
        isEdit: {{ $isEdit ? 'true' : 'false' }},
        originalKode: @js($isEdit ? $pos->kode : ''),
        originalKategori: @js($isEdit ? $pos->kategori->value : ''),
        originalPeriode: @js($activePeriode ?? now()->format('Y-m')),
        bulan: @js($initialBulan),
        tahun: @js($initialTahun),
        nama: @js((string) $initialNama),
        kategori: @js((string) $initialKategori),
        jatah: @js($initialJatah === '' ? '' : (string) $initialJatah),
        terpakai: @js((string) $initialTerpakai),
        frekuensi: @js((string) $initialFrekuensi),
        metode: @js(array_values($initialMetode)),
        nextCodes: @js($nextCodesByCategory),
        prefixMap: @js($prefixMap),

        get periode() {
            return this.tahun + '-' + this.bulan;
        },
        get displayKode() {
            if (this.kategori === '') {
                return 'AUTO-01';
            }
            if (this.isEdit && this.kategori === this.originalKategori && this.periode === this.originalPeriode) {
                return this.originalKode;
            }
            if (this.periode === this.originalPeriode && this.nextCodes[this.kategori]) {
                return this.nextCodes[this.kategori];
            }
            const prefix = this.prefixMap[this.kategori] ?? 'POS';
            return prefix + '-XX';
        },
        get isKodeWillChange() {
            return this.isEdit && (this.kategori !== this.originalKategori || this.periode !== this.originalPeriode);
        },
        get numJatah() {
            const v = parseFloat(this.jatah);
            return Number.isFinite(v) && v > 0 ? v : 0;
        },
        get numTerpakai() {
            const v = parseFloat(this.terpakai);
            return Number.isFinite(v) && v >= 0 ? v : 0;
        },
        get sisaKotor() {
            return Math.round((this.numJatah - this.numTerpakai) * 100) / 100;
        },
        get persenSerapan() {
            if (this.numJatah <= 0) return 0;
            return Math.round((this.numTerpakai / this.numJatah) * 10000) / 100;
        },
        get statusLabel() {
            if (this.persenSerapan > 100) return 'Overbudget';
            if (this.persenSerapan >= 80) return 'Waspada';
            return 'Aman';
        },
        get statusPillClass() {
            if (this.persenSerapan > 100) return 'bg-rose-500/25 text-rose-200 border-rose-400/30';
            if (this.persenSerapan >= 80) return 'bg-amber-400/20 text-amber-200 border-amber-300/30';
            return 'bg-lime-accent/20 text-lime-accent border-lime-accent/25';
        },
        get barColor() {
            if (this.persenSerapan > 100) return '#fb7185';
            if (this.persenSerapan >= 80) return '#fbbf24';
            return '#A3E654';
        },
        formatRupiah(value) {
            const sign = value < 0 ? '-Rp ' : 'Rp ';
            const abs = Math.abs(value);
            const hasDecimal = Math.abs(abs % 1) > 0.001;
            return sign + new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: hasDecimal ? 2 : 0,
                maximumFractionDigits: hasDecimal ? 2 : 0,
            }).format(abs);
        }
    }"
    class="mt-5 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
>
    {{-- Kolom Kiri: Kartu Form Utama --}}
    <form
        method="POST"
        action="{{ $action }}"
        class="lg:col-span-8 bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 rounded-2xl p-6 sm:p-7 space-y-6"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <input type="hidden" name="periode" :value="periode">

        {{-- Bagian 1: IDENTITAS POS --}}
        <section class="space-y-4">
            <h2 class="text-[11px] font-semibold uppercase tracking-[0.08em] text-neutral-500 dark:text-neutral-400">
                Identitas Pos
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                {{-- Kategori Pengeluaran --}}
                <div class="sm:col-span-5">
                    <label for="kategori" class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-1.5">
                        Kategori Pengeluaran <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="kategori"
                        name="kategori"
                        x-model="kategori"
                        required
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-white dark:bg-surface-dark border @error('kategori') border-rose-500 @else border-neutral-200 dark:border-neutral-700 @enderror focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                    >
                        <option value="" disabled @selected($initialKategori === '')>Pilih kategori</option>
                        @foreach ($kategoriList as $kat)
                            <option value="{{ $kat->value }}" @selected($initialKategori === $kat->value)>
                                {{ $kat->prefixKode() }} — {{ $kat->value }}
                            </option>
                        @endforeach
                    </select>
                    @error('kategori')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Periode Bulan & Tahun --}}
                <div class="sm:col-span-4">
                    <span class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-1.5">
                        Periode Anggaran <span class="text-rose-500">*</span>
                    </span>
                    <div class="grid grid-cols-2 gap-2">
                        <label for="periode_bulan" class="sr-only">Bulan</label>
                        <select
                            id="periode_bulan"
                            x-model="bulan"
                            class="w-full px-2.5 py-2.5 rounded-xl text-sm bg-white dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                        >
                            @foreach ($bulanOptions as $kodeBulan => $namaBulan)
                                <option value="{{ $kodeBulan }}">{{ $namaBulan }}</option>
                            @endforeach
                        </select>

                        <label for="periode_tahun" class="sr-only">Tahun</label>
                        <select
                            id="periode_tahun"
                            x-model="tahun"
                            class="w-full px-2.5 py-2.5 rounded-xl text-sm font-mono bg-white dark:bg-surface-dark border border-neutral-200 dark:border-neutral-700 focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                        >
                            @foreach ($tahunOptions as $thn)
                                <option value="{{ $thn }}">{{ $thn }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('periode')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Kode Pos Otomatis (Read-only Preview) --}}
                <div class="sm:col-span-3">
                    <span class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-1.5">
                        Kode Pos
                    </span>
                    <div class="h-[42px] px-3.5 rounded-xl bg-neutral-100/80 dark:bg-surface-dark border border-dashed border-neutral-300 dark:border-neutral-700 flex items-center justify-between">
                        <span class="font-mono text-sm font-bold text-forest dark:text-lime-accent" x-text="displayKode"></span>
                        <span class="text-[10px] font-medium text-neutral-400">Auto</span>
                    </div>
                </div>
            </div>

            <p x-cloak x-show="isKodeWillChange" class="text-[11px] text-amber-700 dark:text-amber-300">
                Kategori atau periode berubah — kode pos akan disesuaikan otomatis saat disimpan.
            </p>

            {{-- Nama Pos Pengeluaran --}}
            <div>
                <label for="nama_pos" class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-1.5">
                    Nama Pos Pengeluaran <span class="text-rose-500">*</span>
                </label>
                <input
                    id="nama_pos"
                    type="text"
                    name="nama_pos"
                    x-model="nama"
                    value="{{ $initialNama }}"
                    required
                    minlength="3"
                    maxlength="80"
                    placeholder="Contoh: Beli Buku Referensi & Modul Praktikum"
                    class="w-full px-3.5 py-2.5 rounded-xl text-sm bg-white dark:bg-surface-dark border @error('nama_pos') border-rose-500 @else border-neutral-200 dark:border-neutral-700 @enderror focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                >
                @error('nama_pos')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>
        </section>

        <hr class="border-neutral-200/80 dark:border-neutral-800">

        {{-- Bagian 2: ANGGARAN & REALISASI --}}
        <section class="space-y-4">
            <h2 class="text-[11px] font-semibold uppercase tracking-[0.08em] text-neutral-500 dark:text-neutral-400">
                Anggaran &amp; Realisasi
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="jatah_anggaran" class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-1.5">
                        Jatah Anggaran (Rp) <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="jatah_anggaran"
                        type="number"
                        step="any"
                        min="1"
                        name="jatah_anggaran"
                        x-model="jatah"
                        value="{{ $initialJatah }}"
                        required
                        placeholder="250000"
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm tabular-angka bg-white dark:bg-surface-dark border @error('jatah_anggaran') border-rose-500 @else border-neutral-200 dark:border-neutral-700 @enderror focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                    >
                    @error('jatah_anggaran')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="terpakai" class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-1.5">
                        Realisasi Terpakai (Rp) <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="terpakai"
                        type="number"
                        step="any"
                        min="0"
                        name="terpakai"
                        x-model="terpakai"
                        value="{{ $initialTerpakai }}"
                        required
                        placeholder="0"
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm tabular-angka bg-white dark:bg-surface-dark border @error('terpakai') border-rose-500 @else border-neutral-200 dark:border-neutral-700 @enderror focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                    >
                    @error('terpakai')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="frekuensi_transaksi" class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-1.5">
                        Frekuensi Transaksi <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="frekuensi_transaksi"
                        type="number"
                        step="1"
                        min="0"
                        name="frekuensi_transaksi"
                        x-model="frekuensi"
                        value="{{ $initialFrekuensi }}"
                        required
                        placeholder="1"
                        class="w-full px-3.5 py-2.5 rounded-xl text-sm tabular-angka bg-white dark:bg-surface-dark border @error('frekuensi_transaksi') border-rose-500 @else border-neutral-200 dark:border-neutral-700 @enderror focus:outline-none focus:border-forest dark:focus:border-lime-accent transition"
                    >
                    @error('frekuensi_transaksi')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            {{-- Metode Pembayaran --}}
            <fieldset class="pt-1">
                <legend class="block text-xs font-semibold text-neutral-800 dark:text-neutral-200 mb-2">
                    Metode Pembayaran <span class="text-rose-500">*</span>
                </legend>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    @foreach ($metodeList as $metode)
                        <label
                            :class="metode.includes(@js($metode->value))
                                ? 'bg-forest/8 dark:bg-lime-accent/10 border-forest dark:border-lime-accent text-forest dark:text-lime-accent'
                                : 'bg-neutral-100/90 dark:bg-surface-dark border-transparent text-neutral-700 dark:text-neutral-300 hover:bg-neutral-200/70 dark:hover:bg-neutral-800'"
                            class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl border text-xs font-medium cursor-pointer transition select-none"
                        >
                            <input
                                type="checkbox"
                                name="metode_bayar[]"
                                value="{{ $metode->value }}"
                                x-model="metode"
                                @checked(in_array($metode->value, $initialMetode, true))
                                class="w-4 h-4 rounded border-neutral-300 dark:border-neutral-600 text-forest focus:ring-forest"
                            >
                            <span>{{ $metode->value }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-2 text-[11px] text-neutral-500 dark:text-neutral-400">
                    Dapat memilih lebih dari satu metode pembayaran yang biasa dipakai.
                </p>
                @error('metode_bayar')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
                @error('metode_bayar.*')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </fieldset>
        </section>

        {{-- Footer Aksi Form --}}
        <div class="pt-4 border-t border-neutral-200/80 dark:border-neutral-800 flex items-center justify-end gap-2.5">
            <a
                href="{{ route('dashboard', ['tab' => 'rincian', 'tahun' => $initialTahun, 'bulan' => $initialBulan]) }}"
                class="px-4 py-2.5 rounded-xl text-xs font-semibold border border-neutral-200 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300 hover:bg-neutral-100 dark:hover:bg-neutral-800 transition"
            >
                Batal
            </a>

            <button
                type="submit"
                class="px-5 py-2.5 rounded-xl text-xs font-semibold bg-forest text-white hover:bg-forest-light transition cursor-pointer"
            >
                {{ $submitLabel }}
            </button>
        </div>
    </form>

    {{-- Kolom Kanan: Kartu Live Preview Gelap + Ringkasan Periode Aktif --}}
    <aside class="lg:col-span-4 lg:sticky lg:top-6 space-y-4">
        <div class="rounded-2xl bg-forest text-white p-5 sm:p-6">
            <div class="flex items-center justify-between gap-2">
                <span
                    class="px-2.5 py-1 rounded-md bg-white/10 font-mono text-[11px] font-semibold tracking-wide text-white/95"
                    x-text="displayKode"
                ></span>
                <span
                    class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border transition-colors duration-200"
                    :class="statusPillClass"
                    x-text="statusLabel"
                ></span>
            </div>

            <div class="mt-4 pb-4 border-b border-white/12">
                <p
                    class="text-xs text-white/60"
                    x-text="kategori !== '' ? kategori : 'Kategori belum dipilih'"
                ></p>
                <h3
                    class="mt-0.5 text-lg font-bold tracking-tight text-white break-words"
                    x-text="nama.trim() !== '' ? nama : 'Nama pos pengeluaran'"
                ></h3>
            </div>

            <dl class="mt-4 space-y-2 text-xs">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-white/65">Jatah Anggaran</dt>
                    <dd class="tabular-angka font-semibold text-white" x-text="formatRupiah(numJatah)"></dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-white/65">Realisasi Terpakai</dt>
                    <dd class="tabular-angka font-semibold text-white" x-text="formatRupiah(numTerpakai)"></dd>
                </div>
            </dl>

            <div class="mt-3.5 h-1.5 rounded-full bg-white/12 overflow-hidden">
                <div
                    class="h-full rounded-full transition-all duration-300"
                    :style="'width:' + Math.min(100, Math.max(0, persenSerapan)) + '%; background-color:' + barColor"
                ></div>
            </div>

            <div class="mt-3.5 flex items-center justify-between gap-3 text-xs">
                <span class="text-white/75">Sisa Sebelum Cadangan</span>
                <span
                    class="tabular-angka text-sm font-bold"
                    :class="sisaKotor < 0 ? 'text-rose-300' : 'text-lime-accent'"
                    x-text="formatRupiah(sisaKotor)"
                ></span>
            </div>
        </div>

        <div class="rounded-2xl bg-white dark:bg-surface-dark-card border border-neutral-200/90 dark:border-neutral-800 p-5 sm:p-6">
            <h2 class="text-sm font-bold text-neutral-900 dark:text-neutral-100">
                Ringkasan {{ $ringkasanAktif['periode_label'] }}
            </h2>
            <p class="mt-1 text-xs text-neutral-500 dark:text-neutral-400">
                {{ $isEdit ? 'Posisi anggaran pada periode ini sebelum perubahan disimpan.' : 'Posisi anggaran periode ini sebelum pos baru ditambahkan.' }}
            </p>

            <dl class="mt-4 pt-4 border-t border-neutral-200/80 dark:border-neutral-800 space-y-3 text-xs">
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-neutral-500 dark:text-neutral-400">Pos Terdaftar</dt>
                    <dd class="font-semibold tabular-angka text-neutral-900 dark:text-neutral-100">
                        {{ $ringkasanAktif['jumlah_pos'] }} pos
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-neutral-500 dark:text-neutral-400">Total Jatah Saat Ini</dt>
                    <dd class="font-semibold tabular-angka text-neutral-900 dark:text-neutral-100">
                        {{ $rp($ringkasanAktif['total_jatah']) }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-neutral-500 dark:text-neutral-400">Total Realisasi</dt>
                    <dd class="font-semibold tabular-angka text-neutral-900 dark:text-neutral-100">
                        {{ $rp($ringkasanAktif['total_terpakai']) }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-3 pt-2 border-t border-neutral-100 dark:border-neutral-800">
                    <dt class="text-neutral-500 dark:text-neutral-400">Kode Otomatis Berikutnya</dt>
                    <dd class="font-mono font-bold text-forest dark:text-lime-accent" x-text="displayKode"></dd>
                </div>
            </dl>
        </div>
    </aside>
</div>