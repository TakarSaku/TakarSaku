@php
    $rp = static function (float|int|string $value): string {
        $num = (float) $value;
        $decimals = fmod(abs($num), 1.0) > 0.001 ? 2 : 0;

        return ($num < 0 ? '-Rp ' : 'Rp ') . number_format(abs($num), $decimals, ',', '.');
    };

    $hasPendapatan = isset($pendapatan) && (bool) ($pendapatan['has_pendapatan'] ?? false);
    $isOverAllocated = $hasPendapatan && (bool) ($pendapatan['is_over_allocated'] ?? false);

    // Logo resmi TakarSaku (lingkaran hijau gelap + ikon dompet lime) dalam SVG murni
    // Menggunakan primitif circle & rect agar 100% tajam di mesin render DomPDF tanpa remote URL.
    $logoSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 36 36">'
        . '<circle cx="18" cy="18" r="17" fill="#0B2615" stroke="#2D5A3D" stroke-width="1"/>'
        . '<rect x="10.2" y="10.5" width="13.2" height="5.5" rx="1.6" ry="1.6" fill="#0B2615" stroke="#A3E654" stroke-width="1.8"/>'
        . '<rect x="10.2" y="13.3" width="14.4" height="12.2" rx="2" ry="2" fill="#0B2615" stroke="#A3E654" stroke-width="1.8"/>'
        . '<rect x="19.8" y="17.2" width="6" height="4.4" rx="1.2" ry="1.2" fill="#0B2615" stroke="#A3E654" stroke-width="1.8"/>'
        . '<circle cx="22.1" cy="19.4" r="0.8" fill="#A3E654"/>'
        . '</svg>';
    $logoDataUri = 'data:image/svg+xml;base64,' . base64_encode($logoSvg);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Evaluasi Uang Saku — {{ $periodeLabel }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 14mm 17mm 14mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5px;
            line-height: 1.45;
            color: #171717;
            background-color: #ffffff;
        }

        .mono {
            font-family: 'DejaVu Sans Mono', monospace;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .text-muted { color: #6b7280; }
        .font-bold { font-weight: bold; }
        .nowrap { white-space: nowrap; }

        /* Footer Tetap di Bawah Setiap Halaman */
        .page-footer {
            position: fixed;
            bottom: -10mm;
            left: 0;
            right: 0;
            border-top: 1px solid #e5e7eb;
            padding-top: 4px;
            font-size: 8px;
            color: #6b7280;
        }

        .page-footer table {
            width: 100%;
            border-collapse: collapse;
        }

        /* Header Dokumen Editorial Forest */
        .doc-header {
            background-color: #11381F;
            color: #ffffff;
            border-radius: 8px;
            padding: 14px 16px;
            margin-bottom: 12px;
        }

        .doc-header table {
            width: 100%;
            border-collapse: collapse;
        }

        .brand-row {
            width: auto;
            border-collapse: collapse;
        }

        .brand-row td {
            padding: 0;
            vertical-align: middle;
        }

        .brand-icon-cell {
            width: 38px;
            padding-right: 8px;
        }

        .brand-logo-img {
            display: block;
            width: 30px;
            height: 30px;
        }

        .brand-title {
            font-size: 15px;
            font-weight: bold;
            line-height: 1.1;
            letter-spacing: -0.2px;
            color: #ffffff;
        }

        .brand-saku {
            color: #A3E654;
        }

        .doc-subtitle {
            margin-top: 6px;
            font-size: 9px;
            color: #d1fae5;
        }

        .doc-meta-right {
            text-align: right;
            font-size: 8.5px;
            color: #e5e7eb;
            line-height: 1.5;
        }

        .doc-meta-right strong {
            color: #ffffff;
        }

        /* Kotak Filter Aktif */
        .filter-box {
            background-color: #F8F9F8;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 8px 11px;
            margin-bottom: 12px;
        }

        .filter-box-title {
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #11381F;
            margin-bottom: 4px;
        }

        .filter-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8.5px;
        }

        .filter-table td {
            padding: 2px 6px 2px 0;
            vertical-align: top;
        }

        .filter-label {
            color: #6b7280;
            width: 96px;
        }

        /* Ringkasan Eksekutif (4 Kartu KPI) */
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 12px -6px;
            page-break-inside: avoid;
        }

        .kpi-card {
            width: 25%;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 9px 10px;
            background-color: #ffffff;
            vertical-align: top;
        }

        .kpi-card-hero {
            background-color: #11381F;
            border-color: #11381F;
            color: #ffffff;
        }

        .kpi-label {
            font-size: 7.5px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #6b7280;
            margin-bottom: 4px;
        }

        .kpi-card-hero .kpi-label {
            color: #bbf7d0;
        }

        .kpi-value {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 12px;
            font-weight: bold;
            color: #171717;
        }

        .kpi-card-hero .kpi-value {
            color: #A3E654;
        }

        .kpi-sub {
            margin-top: 3px;
            font-size: 7.5px;
            color: #6b7280;
        }

        .kpi-card-hero .kpi-sub {
            color: #d1fae5;
        }

        /* Kotak Plafon Pendapatan Bulanan */
        .income-box {
            background-color: #F8F9F8;
            border: 1px solid #d1e3d6;
            border-radius: 6px;
            padding: 9px 11px;
            margin-bottom: 14px;
            page-break-inside: avoid;
        }

        .income-box-over {
            background-color: #fff1f2;
            border-color: #fda4af;
        }

        .income-head {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7px;
        }

        .income-head td {
            padding: 0;
            vertical-align: middle;
        }

        .income-title {
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #11381F;
        }

        .income-box-over .income-title {
            color: #9f1239;
        }

        .income-grid {
            width: 100%;
            border-collapse: collapse;
        }

        .income-grid td {
            width: 25%;
            padding: 4px 8px 2px 0;
            vertical-align: top;
        }

        .income-metric-label {
            font-size: 7.5px;
            color: #6b7280;
            margin-bottom: 2px;
        }

        .income-metric-val {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 10.5px;
            font-weight: bold;
            color: #171717;
        }

        .income-note {
            margin-top: 6px;
            padding-top: 5px;
            border-top: 1px solid #e5e7eb;
            font-size: 7.5px;
            color: #4b5563;
        }

        .income-box-over .income-note {
            border-top-color: #fecdd3;
            color: #9f1239;
        }

        .text-danger { color: #be123c; }
        .text-safe { color: #15803d; }

        /* Judul Bagian */
        .section-title {
            font-size: 10.5px;
            font-weight: bold;
            color: #11381F;
            border-bottom: 1.5px solid #11381F;
            padding-bottom: 3px;
            margin: 14px 0 8px 0;
            page-break-after: avoid;
        }

        .section-note {
            font-size: 8px;
            color: #6b7280;
            margin: -4px 0 8px 0;
        }

        /* Tabel Data Utama */
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        table.data-table thead {
            display: table-header-group;
        }

        table.data-table tr {
            page-break-inside: avoid;
        }

        table.data-table th {
            background-color: #F3F5F3;
            color: #374151;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 6px 6px;
            border-top: 1px solid #d1d5db;
            border-bottom: 1px solid #9ca3af;
            text-align: left;
        }

        table.data-table th.text-right {
            text-align: right;
        }

        table.data-table td {
            padding: 5.5px 6px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
            font-size: 8.5px;
        }

        table.data-table tfoot td {
            background-color: #F8F9F8;
            border-top: 1.5px solid #11381F;
            border-bottom: 1.5px solid #11381F;
            font-weight: bold;
            padding: 6.5px 6px;
        }

        /* Progress Bar CSS Murni */
        .bar-track {
            width: 100%;
            height: 5px;
            background-color: #e5e7eb;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 3px;
        }

        .bar-fill {
            height: 5px;
            border-radius: 3px;
        }

        /* Badge Status & Kode */
        .code-tag {
            font-family: 'DejaVu Sans Mono', monospace;
            font-size: 8px;
            font-weight: bold;
            background-color: #f3f4f6;
            color: #1f2937;
            padding: 1.5px 4px;
            border-radius: 3px;
        }

        .badge {
            display: inline-block;
            padding: 1.5px 6px;
            border-radius: 9px;
            font-size: 7.5px;
            font-weight: bold;
            white-space: nowrap;
        }

        .badge-aman {
            background-color: #dcfce7;
            color: #166534;
        }

        .badge-waspada {
            background-color: #fef3c7;
            color: #92400e;
        }

        .badge-overbudget {
            background-color: #ffe4e6;
            color: #9f1239;
        }

        .empty-box {
            border: 1px dashed #d1d5db;
            border-radius: 6px;
            padding: 12px;
            text-align: center;
            color: #6b7280;
            font-size: 8.5px;
            margin-bottom: 10px;
        }

        .footnote {
            margin-top: 6px;
            font-size: 7.5px;
            color: #6b7280;
            line-height: 1.4;
        }
    </style>
</head>
<body>
    {{-- Footer Berulang di Setiap Halaman --}}
    <div class="page-footer">
        <table>
            <tr>
                <td>TakarSaku &bull; Laporan Evaluasi Uang Saku Bulanan ({{ $user->name }})</td>
                <td class="text-right mono">Dicetak {{ $generatedAt->format('d/m/Y H:i') }} WIB</td>
            </tr>
        </table>
    </div>

    {{-- Header Dokumen --}}
    <div class="doc-header">
        <table>
            <tr>
                <td style="width: 60%; vertical-align: middle;">
                    <table class="brand-row">
                        <tr>
                            <td class="brand-icon-cell">
                                <img src="{{ $logoDataUri }}" alt="Logo TakarSaku" class="brand-logo-img">
                            </td>
                            <td>
                                <div class="brand-title">Takar<span class="brand-saku">Saku</span></div>
                            </td>
                        </tr>
                    </table>
                    <div class="doc-subtitle">Laporan Evaluasi &amp; Realisasi Uang Saku &mdash; {{ $periodeLabel }}</div>
                </td>
                <td style="width: 40%; vertical-align: middle;" class="doc-meta-right">
                    <div><strong>{{ $user->name }}</strong></div>
                    <div class="mono">{{ $user->email }}</div>
                    <div>Tanggal Cetak: {{ $generatedAt->format('d/m/Y H:i') }}</div>
                </td>
            </tr>
        </table>
    </div>

    {{-- Metadata Filter Aktif --}}
    <div class="filter-box">
        <div class="filter-box-title">Cakupan &amp; Filter Aktif</div>
        <table class="filter-table">
            <tr>
                <td class="filter-label">Periode</td>
                <td><strong>{{ $filters['periode'] }}</strong></td>
                <td class="filter-label">Simulasi Cadangan</td>
                <td class="mono"><strong>{{ $filters['cadangan'] }}</strong></td>
            </tr>
            <tr>
                <td class="filter-label">Kategori</td>
                <td>{{ $filters['kategori'] }}</td>
                <td class="filter-label">Rentang Transaksi</td>
                <td>{{ $filters['rentang_tanggal'] }}</td>
            </tr>
            <tr>
                <td class="filter-label">Pos Spesifik</td>
                <td>{{ $filters['pos'] }}</td>
                <td class="filter-label">Kata Kunci</td>
                <td>{{ $filters['pencarian'] ?? '—' }}</td>
            </tr>
        </table>
    </div>

    {{-- Ringkasan Eksekutif --}}
    <table class="kpi-table">
        <tr>
            <td class="kpi-card kpi-card-hero">
                <div class="kpi-label">Sisa Aktual (Kotor)</div>
                <div class="kpi-value">{{ $rp($totals['sisa_kotor']) }}</div>
                <div class="kpi-sub">Serapan {{ number_format($totals['persen_serapan'], 1, ',', '.') }}% ({{ $totals['jumlah_pos'] }} pos)</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Total Jatah</div>
                <div class="kpi-value">{{ $rp($totals['total_jatah']) }}</div>
                <div class="kpi-sub">Cadangan {{ $persenCadangan }}%: {{ $rp($totals['dana_cadangan']) }}</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Realisasi Terpakai</div>
                <div class="kpi-value">{{ $rp($totals['total_terpakai']) }}</div>
                <div class="kpi-sub">Frekuensi total: {{ $totals['total_frekuensi'] }} kali</div>
            </td>
            <td class="kpi-card">
                <div class="kpi-label">Sisa Efektif ({{ $persenCadangan }}%)</div>
                <div class="kpi-value {{ $totals['is_defisit_cadangan'] ? 'text-danger' : 'text-safe' }}">
                    {{ $rp($totals['sisa_efektif']) }}
                </div>
                <div class="kpi-sub {{ $totals['is_defisit_cadangan'] ? 'text-danger font-bold' : 'text-safe font-bold' }}">
                    {{ $totals['status_efektif'] }}
                </div>
            </td>
        </tr>
    </table>

    {{-- Rekapitulasi Plafon Pendapatan vs Perencanaan Alokasi --}}
    @if ($hasPendapatan)
        <div class="income-box {{ $isOverAllocated ? 'income-box-over' : '' }}">
            <table class="income-head">
                <tr>
                    <td class="income-title">Plafon Pendapatan vs Perencanaan Alokasi ({{ $periodeLabel }})</td>
                    <td class="text-right">
                        <span class="badge {{ $isOverAllocated ? 'badge-overbudget' : 'badge-aman' }}">
                            {{ $pendapatan['status_alokasi'] }}
                        </span>
                    </td>
                </tr>
            </table>
            <table class="income-grid">
                <tr>
                    <td>
                        <div class="income-metric-label">Plafon Pendapatan</div>
                        <div class="income-metric-val">{{ $rp($pendapatan['total_pendapatan']) }}</div>
                    </td>
                    <td>
                        <div class="income-metric-label">Total Jatah Dialokasikan</div>
                        <div class="income-metric-val">{{ $rp($pendapatan['total_jatah']) }}</div>
                    </td>
                    <td>
                        <div class="income-metric-label">
                            {{ $isOverAllocated ? 'Defisit Perencanaan' : 'Sisa Belum Dialokasikan' }}
                        </div>
                        <div class="income-metric-val {{ $isOverAllocated ? 'text-danger' : 'text-safe' }}">
                            {{ $rp($pendapatan['sisa_belum_dialokasikan']) }}
                        </div>
                    </td>
                    <td style="padding-right: 0;">
                        <div class="income-metric-label">Rasio Alokasi</div>
                        <div class="income-metric-val {{ $isOverAllocated ? 'text-danger' : '' }}">
                            {{ number_format((float) $pendapatan['persen_alokasi'], 1, ',', '.') }}%
                        </div>
                        <div class="bar-track">
                            <div class="bar-fill" style="width: {{ min(100, max(0, (float) $pendapatan['persen_alokasi'])) }}%; background-color: {{ $isOverAllocated ? '#e11d48' : '#11381F' }};"></div>
                        </div>
                    </td>
                </tr>
            </table>
            @if ($isOverAllocated)
                <div class="income-note">
                    <strong>Peringatan:</strong> Total jatah seluruh pos periode ini melampaui plafon pendapatan sebesar
                    <span class="mono font-bold">{{ $rp($pendapatan['nominal_over_allocated']) }}</span>.
                </div>
            @endif
        </div>
    @endif

    {{-- Bagian 1: Rekapitulasi per Kategori --}}
    <div class="section-title">1. Rekapitulasi Realisasi per Kategori</div>
    @if ($kategoriStats === [])
        <div class="empty-box">Tidak ada data kategori yang sesuai dengan filter aktif.</div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 10%;">Prefix</th>
                    <th style="width: 24%;">Kategori</th>
                    <th class="text-right" style="width: 8%;">Pos</th>
                    <th class="text-right" style="width: 17%;">Jatah</th>
                    <th class="text-right" style="width: 17%;">Terpakai</th>
                    <th style="width: 14%;">Serapan</th>
                    <th class="text-right" style="width: 10%;">Proporsi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($kategoriStats as $stat)
                    <tr>
                        <td><span class="code-tag">{{ $stat['prefix'] }}</span></td>
                        <td class="font-bold">{{ $stat['label'] }}</td>
                        <td class="text-right mono">{{ $stat['jumlah_pos'] }}</td>
                        <td class="text-right mono nowrap">{{ $rp($stat['jatah_anggaran']) }}</td>
                        <td class="text-right mono nowrap">{{ $rp($stat['terpakai']) }}</td>
                        <td>
                            <div class="mono" style="font-size: 8px;">{{ number_format($stat['persen_serapan'], 1, ',', '.') }}%</div>
                            <div class="bar-track">
                                <div class="bar-fill" style="width: {{ min(100, max(0, $stat['persen_serapan'])) }}%; background-color: {{ $stat['warna'] }};"></div>
                            </div>
                        </td>
                        <td class="text-right mono">{{ number_format($stat['proporsi_serapan'], 1, ',', '.') }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- Bagian 2: Rincian Alokasi Pos Pengeluaran --}}
    <div class="section-title">2. Rincian Alokasi Pos Pengeluaran</div>
    @if ($rincianItems->isEmpty())
        <div class="empty-box">Tidak ada pos pengeluaran yang cocok dengan filter aktif pada {{ $periodeLabel }}.</div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 10%;">Kode</th>
                    <th style="width: 26%;">Pos &amp; Kategori</th>
                    <th class="text-right" style="width: 13%;">Jatah</th>
                    <th class="text-right" style="width: 13%;">Terpakai</th>
                    <th class="text-right" style="width: 13%;">Sisa Efektif</th>
                    <th style="width: 13%;">Serapan</th>
                    <th style="width: 12%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rincianItems as $item)
                    @php
                        $badgeClass = match ($item['status']) {
                            \App\Enums\StatusSerapan::Overbudget => 'badge-overbudget',
                            \App\Enums\StatusSerapan::Waspada => 'badge-waspada',
                            default => 'badge-aman',
                        };
                        $barColor = $item['persen_serapan'] > 100
                            ? '#e11d48'
                            : ($item['persen_serapan'] >= 80 ? '#d97706' : '#15803d');
                    @endphp
                    <tr>
                        <td class="nowrap">
                            <span class="code-tag">{{ $item['kode'] }}</span>
                            @if ($isAnnualView)
                                <div style="font-size: 7px; color: #6b7280; margin-top: 2px;">{{ $item['periode_label'] }}</div>
                            @endif
                        </td>
                        <td>
                            <div class="font-bold">{{ $item['nama_pos'] }}</div>
                            <div class="text-muted" style="font-size: 7.5px;">
                                {{ $item['kategori']->value }} &bull; {{ $item['frekuensi_transaksi'] }}x &bull; {{ implode(', ', $item['metode_bayar']) }}
                            </div>
                        </td>
                        <td class="text-right mono nowrap">{{ $rp($item['jatah_anggaran']) }}</td>
                        <td class="text-right mono nowrap">{{ $rp($item['terpakai']) }}</td>
                        <td class="text-right mono nowrap font-bold {{ $item['sisa_efektif'] < 0 ? 'text-danger' : 'text-safe' }}">
                            {{ $rp($item['sisa_efektif']) }}
                        </td>
                        <td>
                            <div class="mono" style="font-size: 8px;">
                                {{ number_format($item['persen_serapan'], 1, ',', '.') }}% (Lv.{{ $item['level_serapan'] }})
                            </div>
                            <div class="bar-track">
                                <div class="bar-fill" style="width: {{ min(100, max(0, $item['persen_serapan'])) }}%; background-color: {{ $barColor }};"></div>
                            </div>
                        </td>
                        <td class="nowrap">
                            <span class="badge {{ $badgeClass }}">{{ $item['status']->value }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">Total Rekapitulasi ({{ $totals['jumlah_pos'] }} pos &bull; {{ $totals['total_frekuensi'] }}x)</td>
                    <td class="text-right mono nowrap">{{ $rp($totals['total_jatah']) }}</td>
                    <td class="text-right mono nowrap">{{ $rp($totals['total_terpakai']) }}</td>
                    <td class="text-right mono nowrap {{ $totals['is_defisit_cadangan'] ? 'text-danger' : 'text-safe' }}">
                        {{ $rp($totals['sisa_efektif']) }}
                    </td>
                    <td class="mono">{{ number_format($totals['persen_serapan'], 1, ',', '.') }}%</td>
                    <td class="nowrap {{ $totals['is_defisit_cadangan'] ? 'text-danger' : 'text-safe' }}">
                        {{ $totals['status_efektif'] }}
                    </td>
                </tr>
            </tfoot>
        </table>
    @endif

    {{-- Bagian 3: Lampiran Riwayat Transaksi Harian --}}
    <div class="section-title">3. Lampiran Riwayat Transaksi Harian</div>
    <div class="section-note">
        Cakupan tanggal: {{ $filters['rentang_tanggal'] }} &bull; {{ $transaksiSummary['jumlah'] }} transaksi tercatat &bull; Rata-rata {{ $rp($transaksiSummary['rata_rata']) }}/transaksi.
    </div>

    @if ($transaksiList->isEmpty())
        <div class="empty-box">Belum ada transaksi harian yang tercatat pada cakupan filter ini.</div>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 12%;">Tanggal</th>
                    <th style="width: 10%;">Kode</th>
                    <th style="width: 24%;">Pos Pengeluaran</th>
                    <th style="width: 27%;">Catatan</th>
                    <th style="width: 12%;">Metode</th>
                    <th class="text-right" style="width: 15%;">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transaksiList as $trx)
                    <tr>
                        <td class="mono nowrap">{{ $trx->tanggal->format('d/m/Y') }}</td>
                        <td class="nowrap"><span class="code-tag">{{ $trx->posUangSaku->kode }}</span></td>
                        <td>
                            <div class="font-bold">{{ $trx->posUangSaku->nama_pos }}</div>
                            <div class="text-muted" style="font-size: 7.5px;">{{ $trx->posUangSaku->kategori->value }}</div>
                        </td>
                        <td>{{ $trx->catatan ?: '—' }}</td>
                        <td class="nowrap">{{ $trx->metode_bayar->value }}</td>
                        <td class="text-right mono font-bold nowrap">{{ $rp($trx->nominal) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5">Subtotal Transaksi Tercatat ({{ $transaksiSummary['jumlah'] }} transaksi)</td>
                    <td class="text-right mono nowrap">{{ $rp($transaksiSummary['total_nominal']) }}</td>
                </tr>
            </tfoot>
        </table>
    @endif

    <p class="footnote">
        Catatan: Lampiran Riwayat Transaksi memuat pengeluaran harian yang dicatat melalui fitur Catat Cepat sesuai rentang tanggal aktif.
        Penyesuaian realisasi manual yang dilakukan langsung pada formulir pos tetap tercermin pada tabel Rincian Alokasi di atas.
    </p>
</body>
</html>