# TakarSaku (Tata Kelola Anggaran & Uang Saku)

### Sistem Pengelolaan, Perencanaan Plafon Pendapatan, & Evaluasi Uang Saku Bulanan Berbasis Web

![Laravel](https://img.shields.io/badge/Laravel_13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP_8.5-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL_8.4-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS_v4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)
![Alpine.js](https://img.shields.io/badge/Alpine.js-8BC0D0?style=for-the-badge&logo=alpine.js&logoColor=black)
![Pest PHP](https://img.shields.io/badge/Pest_PHP-F28B50?style=for-the-badge&logo=php&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-2496ED?style=for-the-badge&logo=docker&logoColor=white)
![Railway](https://img.shields.io/badge/Railway-0B0D0E?style=for-the-badge&logo=railway&logoColor=white)

Selamat datang di repositori resmi **TakarSaku**, aplikasi web manajemen keuangan mahasiswa berbasis **Laravel & MySQL** yang dirancang untuk mengatur plafon pendapatan bulanan, mengalokasikan pos anggaran lintas prioritas, mencatat pengeluaran harian secara atomik, mensimulasikan dana cadangan (`0%`–`20%`), hingga mencetak laporan evaluasi PDF siap arsip.

---

## Ringkasan Proyek

Mahasiswa kos sering terjebak pada **ilusi saldo kotor**—merasa uang saku masih cukup karena hanya melihat sisa total, tanpa memperhitungkan porsi dana darurat maupun keseimbangan antara total rencana belanja terhadap pemasukan nyata bulan tersebut.

Berawal dari prototipe PHP natif berbasis sesi (`Pertemuan 10–11`), **TakarSaku** kini telah berevolusi penuh menjadi aplikasi *full-stack* multi-pengguna dengan basis data relasional MySQL, arsitektur *Service Layer*, proteksi keamanan lapis ganda (Anti-IDOR, *Rate Limiting*, transaksi atomik), antarmuka **Editorial Forest** (*Light & Dark Mode*), serta 33 kasus uji otomatis (**Pest PHP**).

---

## Anggota Tim

| Nama | NPM | Status |
| :--- | :--- | :--- |
| **Gihan Dimas Ardiyan** | 2240501145 | Aktif |
| **Alin Rahma Herdiyanti** | 2320501098 | Aktif |
| **Rizky Aulia Zahra** | 2330501103 | Aktif |
| **Muhammad Hatta Mabarun Khalifatullah** | 2340501139 | Aktif |

---

## Fitur Utama & Arsitektur Solusi

### 1. Autentikasi Multi-User, Keamanan Sesi, & Anti-IDOR
* **Registrasi & Login Aman:** Verifikasi kredensial dengan hashing **Bcrypt (12 rounds)**, manajemen sesi berbasis database (`SESSION_DRIVER=database`), regenerasi ID sesi saat login (`session()->regenerate()`), serta logout aman via `POST /logout` (`invalidate()` + `regenerateToken()`).
* **Login Rate Limiter:** Pembatasan maksimal **5 percobaan gagal per 60 detik** per kombinasi `email|IP` (`LoginRequest`) dengan jeda tunggu dinamis (*temporary lockout*) dan reset otomatis saat login berhasil.
* **Proteksi Anti-IDOR (`403 Forbidden`):** Pembatasan kepemilikan resource pada seluruh aksi mutasi melalui `PosUangSakuPolicy`, `TransaksiPosPolicy`, dan `PendapatanBulananPolicy`, serta pencegahan *Mass Assignment* dengan mengeluarkan `user_id` dari `$fillable`.
* **Keamanan Web:** Proteksi token CSRF di seluruh formulir, *auto-escaping* Blade (`{{ }}`) untuk pencegahan XSS, dan sinkronisasi *cookie* tema berflag `HttpOnly` & `SameSite=Lax`.

### 2. Plafon Pendapatan Bulanan & *Soft Warning* (Perencanaan Anggaran)
* **Kontrol Pemasukan per Periode:** Pengguna dapat menetapkan, mengubah (idempoten `updateOrCreate`), atau menghapus plafon pendapatan bulanan (`pendapatan_bulanan`) langsung dari banner & modal di Dasbor.
* **Hitung Dinamis Tanpa Desinkronisasi:** Sisa saldo pendapatan tidak dikurangi secara destruktif di kolom database, melainkan dihitung secara dinamis di `BudgetEvaluatorService::evaluateIncomeAllocation()` (`Sisa Belum Dialokasikan = Total Pendapatan - Total Jatah Pos`), mendukung tampilan bulanan maupun agregasi tahunan (`Semua Bulan`).
* **Live Preview Potong Saldo:** Saat mengetik nominal `jatah_anggaran` pada form Tambah/Edit Pos (Alpine.js), kartu pratinjau langsung memotong sisa saldo pendapatan secara *real-time* dan menampilkan **Soft Warning** jika total perencanaan melebihi plafon tanpa memblokir penyimpanan.

### 3. Dasbor 2 Tab & Mesin Evaluasi (`BudgetEvaluatorService`)
* **Filter Periode Fleksibel:** Beralih antar bulan, tahun, hingga mode **Rekap Tahunan (`Semua Bulan`)**, lengkap dengan pemilih **Simulasi Dana Cadangan (`0%`, `5%`, `10%`, `15%`, `20%`)**.
* **Tab Ringkasan (*Editorial Bento Grid*):** Menampilkan perbandingan **Sisa Aktual (Kotor)** vs **Sisa Efektif** (status *Batas Aman* / *Defisit Cadangan*), **Grafik Donat CSS murni (`conic-gradient`)** tanpa library JS tambahan, progres 4 kategori prioritas (`POK`, `AKD`, `PNJ`, `GYH`), dan daftar **4 Pos Perlu Perhatian** (serapan `≥ 80%`).
* **Tab Rincian Alokasi:** Dilengkapi pencarian kata kunci (`q`) dan filter kategori, tabel 7 kolom ringkas bebas *scroll* horizontal pada layar desktop (`≥ 1280px`), tata letak kartu responsif 1–2 kolom untuk tablet/mobile (`< 1280px`), serta baris **Total Rekapitulasi**.

### 4. CRUD Pos Pengeluaran, Auto-Code Konkuren, & Salin Bulan Lalu
* **Form 7 Field & Input Array:** Memproses checkbox array `metode_bayar[]` (`Tunai`, `QRIS`, `Transfer Bank`, `E-Wallet`), validasi *FormRequest* per field, *sticky form*, serta pola *Post-Redirect-Get* (PRG) dengan *flash message*.
* **Auto-Code Aman Konkurensi:** Menghasilkan kode otomatis per kategori (`POK-01`, `AKD-01`, `PNJ-01`, `GYH-01`) yang di-reset tiap bulan dan otomatis diperbarui saat kategori/periode diubah, dieksekusi di dalam `DB::transaction()` + `lockForUpdate()`.
* **Salin Struktur Bulan Lalu (`POST /pos/copy-previous`):** Tersedia otomatis pada *Empty State* bulan baru untuk menyalin seluruh pos bulan sebelumnya secara idempoten dengan reset `terpakai = 0` dan `frekuensi_transaksi = 0`.

### 5. Catat Cepat (*Quick Spend*) & Riwayat Transaksi Atomik
* **Transaksi Atomik (`QuickSpendService`):** Pencatatan pengeluaran harian lewat modal *Catat Cepat* (bebas maupun terkunci pada pos tertentu) memperbarui tabel `transaksi_pos` sekaligus `terpakai`, `frekuensi_transaksi`, dan daftar `metode_bayar` pada `pos_uang_saku` dalam satu `DB::transaction()` + `lockForUpdate()`.
* **Validasi Periode & Error Bag Terpisah:** Memastikan tanggal transaksi sesuai bulan periode pos tujuan dan memakai *named error bag* `quickSpend` agar validasi modal tidak bentrok dengan form lain.
* **Riwayat Transaksi & Rollback Aman:** Halaman `/transaksi` memuat data dengan *eager loading* `with('posUangSaku')` (bebas N+1), filter periode, rentang tanggal (*auto-swap* otomatis), kategori, pos, serta penghapusan transaksi yang otomatis mengembalikan nilai `terpakai` & `frekuensi_transaksi` dengan batas aman `max(0, ...)`.

### 6. Export Laporan PDF (DomPDF) & Preferensi Tema Global
* **Laporan PDF A4 Portrait:** Endpoint `GET /laporan/pdf` mendukung mode **Unduh (`download`)** dan **Pratinjau Tab Baru (`stream`)** sesuai seluruh filter aktif (`ReportFilterService`), lengkap dengan kop *Editorial Forest* (logo SVG Base64 lokal), 4 KPI, **Rekapitulasi Plafon Pendapatan vs Alokasi**, rekap kategori, rincian pos, dan lampiran transaksi harian berzona waktu **WIB** (`APP_TIMEZONE=Asia/Jakarta`).
* **Keamanan DomPDF:** Mematikan `isRemoteEnabled` (anti-SSRF) dan `isPhpEnabled` (anti-RCE), serta mengabaikan `pos_id` lintas pengguna.
* **Dark / Light Mode Persisten:** Beralih tema secara instan (*Optimistic UI*) lalu menyimpannya melalui `PATCH /preferences/theme` ke kolom `users.theme_preference` dan *cookie* `takarsaku_theme` (30 hari).

---

## Tech Stack & Arsitektur Basis Data

| Lapisan | Teknologi | Keterangan |
| :--- | :--- | :--- |
| **Backend** | Laravel 13, PHP 8.5 | MVC + Service Layer (`BudgetEvaluatorService`, `QuickSpendService`, `ReportFilterService`) |
| **Basis Data** | MySQL 8.4 | Tipe `DECIMAL(15,2) UNSIGNED`, `CHAR(7)` untuk periode, FK `ON DELETE CASCADE` |
| **Frontend** | Blade, Tailwind CSS v4, Alpine.js, Vite | Responsif mobile-first, tema *Editorial Forest* (`#11381F` & `#A3E654`) |
| **PDF Engine** | `barryvdh/laravel-dompdf` | Render offline A4 Portrait dengan SVG Base64 & font `DejaVu Sans` |
| **Pengujian** | Pest PHP | 33 kasus uji otomatis (Unit & Feature: evaluasi, CRUD, Quick Spend, Pendapatan, Anti-IDOR, PDF) |
| **Infrastruktur** | Docker Compose & Railway | Container lokal (`localhost:8001`) dan deploy produksi HTTPS otomatis |

### Ringkasan Tabel Utama

1. **`users`** — Data akun pengguna, password Bcrypt, dan `theme_preference` (`light`/`dark`).
2. **`pendapatan_bulanan`** — Plafon pemasukan per bulan (`user_id`, `periode`, `nominal`, `catatan`) dengan constraint `UNIQUE(user_id, periode)`.
3. **`pos_uang_saku`** — Daftar pos anggaran (`user_id`, `periode`, `kode`, `nama_pos`, `kategori`, `jatah_anggaran`, `terpakai`, `frekuensi_transaksi`, `metode_bayar JSON`) dengan `UNIQUE(user_id, periode, kode)`.
4. **`transaksi_pos`** — Rincian transaksi harian (`user_id`, `pos_uang_saku_id` `ON DELETE CASCADE`, `tanggal`, `nominal`, `metode_bayar`, `catatan`).
5. **`sessions` & `cache`** — Penyimpanan sesi database dan *hit counter* untuk *Rate Limiter* login.

---

## Ringkasan Endpoint Utama

| Method | Endpoint | Nama Rute | Deskripsi |
| :--- | :--- | :--- | :--- |
| `GET` / `POST` | `/login`, `/register` | `login`, `register` | Autentikasi & pendaftaran akun baru (middleware `guest`) |
| `POST` | `/logout` | `logout` | Mengakhiri sesi pengguna secara aman |
| `PATCH` | `/preferences/theme` | `preferences.theme` | Sinkronisasi tema terang/gelap ke DB & cookie |
| `GET` | `/` | `dashboard` | Dasbor Ringkasan & Rincian Alokasi (filter tahun, bulan/`all`, cadangan, `q`, kategori) |
| `POST` / `DELETE` | `/pendapatan`, `/pendapatan/{id}` | `pendapatan.upsert`, `pendapatan.destroy` | Simpan/ubah plafon pendapatan bulanan & hapus plafon (Anti-IDOR) |
| `GET` / `POST` / `PUT` / `DELETE` | `/pos/*` | `pos.create`, `store`, `edit`, `update`, `destroy`, `copy-previous` | CRUD Pos Pengeluaran & salin struktur bulan sebelumnya |
| `GET` / `POST` / `DELETE` | `/transaksi/*` | `transaksi.index`, `store`, `destroy` | Riwayat transaksi, Catat Cepat atomik, & hapus + rollback |
| `GET` | `/laporan/pdf` | `laporan.pdf` | Export PDF (`mode=download` atau `mode=stream`) sesuai filter aktif |

---

## Cara Instalasi & Menjalankan Proyek

### Opsi A — Menggunakan Docker Compose (Direkomendasikan)

**Prasyarat:** Git dan Docker Desktop sudah terpasang serta berjalan.

1. **Clone repositori & masuk ke folder proyek:**
   ```bash
   git clone [https://github.com/TakarSaku/takarsaku.git](https://github.com/TakarSaku/takarsaku.git)
   cd takarsaku
   ```

2. **Salin konfigurasi environment:**
   ```bash
   cp .env.example .env
   ```
   *(Di Windows PowerShell gunakan `Copy-Item .env.example .env`. Pastikan `APP_TIMEZONE=Asia/Jakarta`, serta `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` sesuai konfigurasi `docker-compose.yml`.)*

3. **Jalankan container Docker:**
   ```bash
   docker compose up -d --build
   ```

4. **Install dependensi, generate key, migrasi, seeder, & build aset frontend:**
   ```bash
   docker compose exec app composer install
   docker compose exec app php artisan key:generate
   docker compose exec app php artisan migrate --seed
   docker compose exec app npm install
   docker compose exec app npm run build
   ```

5. **Akses aplikasi di browser:**
   Buka **[http://localhost:8001](http://localhost:8001)**

---

### Opsi B — Instalasi Lokal Tanpa Docker (PHP & MySQL Native)

**Prasyarat:** PHP `>= 8.2` (ekstensi `pdo_mysql`, `mbstring`, `gd`, `dom`, `xml`), Composer, Node.js `>= 20`, dan MySQL `8.x`.

1. **Clone repositori & install dependensi:**
   ```bash
   git clone [https://github.com/TakarSaku/takarsaku.git](https://github.com/TakarSaku/takarsaku.git)
   cd takarsaku
   composer install
   npm install
   ```

2. **Konfigurasi `.env` & database MySQL:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Buat database MySQL (misal `takarsaku`), lalu sesuaikan `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=takarsaku`, `DB_USERNAME`, `DB_PASSWORD`, dan `APP_TIMEZONE=Asia/Jakarta` pada file `.env`.

3. **Migrasi database, isi data demo, & build frontend:**
   ```bash
   php artisan migrate --seed
   npm run build
   ```

4. **Jalankan server pengembangan:**
   ```bash
   php artisan serve
   ```
   Buka **[http://127.0.0.1:8000](http://127.0.0.1:8000)** (gunakan `npm run dev` pada terminal terpisah jika sedang mengedit tampilan Tailwind/Blade secara langsung).

---

## Akun Demo & Dataset Bawaan (`PosUangSakuSeeder`)

Untuk memudahkan demonstrasi, jalankan `PosUangSakuSeeder` (otomatis terisi saat `--seed`, atau panggil ulang kapan saja secara idempoten):

```bash
docker compose exec app php artisan db:seed --class=PosUangSakuSeeder
```

* **Email Demo (Lokal):** `demo@takarsaku.test` *(atau sesuai variabel `DEMO_USER_EMAIL` di `.env`)*
* **Kata Sandi Demo (Lokal):** `password123` *(atau sesuai `DEMO_USER_PASSWORD` di `.env`)*
* **Skenario Data Demo Bulan Berjalan:**
  * **Plafon Pendapatan:** `Rp 3.200.000` → setelah 10 pos (`Rp 3.000.000`), tersisa **`Rp 200.000`** belum dialokasikan (`93,8%`).
  * **Total Realisasi Terpakai:** `Rp 2.660.000` (Serapan `88,7%`, Sisa Kotor `Rp 340.000`), termasuk 1 pos *Overbudget* (`AKD-02` sebesar `112%`) dan 6 contoh transaksi harian.
  * **Pembuktian Simulasi Cadangan:** Pada cadangan **5%** menghasilkan **`+Rp 190.000` (Batas Aman)**, sedangkan pada cadangan **15%** langsung berubah menjadi **`-Rp 110.000` (Defisit Cadangan)**.

---

## Pengujian Otomatis (Pest PHP)

Seluruh logika inti, keamanan Anti-IDOR, *Rate Limit*, atomisitas transaksi, plafon pendapatan, hingga validasi berkas PDF diuji secara otomatis menggunakan **Pest PHP** (33 kasus uji):

```bash
# Menggunakan Docker
docker compose exec app php artisan test

# Menjalankan suite spesifik (contoh: fitur Pendapatan Bulanan)
docker compose exec app php artisan test --filter=PendapatanBulananTest
```

Cakupan pengujian meliputi:
* `BudgetEvaluatorServiceTest` — Rumus sisa kotor, sisa efektif, status serapan, level 1–5, sorting prioritas, & donat CSS.
* `PendapatanBulananTest` — Upsert plafon pendapatan, pemotongan saldo dinamis, *Soft Warning* over-allocated, Anti-IDOR `403`, & integrasi PDF.
* `PosUangSakuTest` — Auto-code per kategori/periode, *re-numbering* saat edit, salin bulan lalu idempoten, validasi, & Anti-IDOR.
* `QuickSpendTransaksiTest` — Pencatatan & rollback atomik, validasi tanggal periode, filter rentang tanggal, & Anti-IDOR.
* `ReportPdfExportTest` — Validasi output `%PDF-` mode `download` & `stream`, filter kategori/tanggal, & proteksi `pos_id` lintas user.

---

## Deployment Produksi (Railway)

Aplikasi dikonfigurasi siap *deploy* ke **Railway** menggunakan Docker *multi-stage* dan variabel environment produksi:
* Pastikan variabel `APP_ENV=production`, `APP_DEBUG=false`, `APP_TIMEZONE=Asia/Jakarta`, `APP_URL=https://<domain-anda>`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, serta kredensial MySQL Railway sudah terpasang.
* `AppServiceProvider` otomatis memaksa skema **HTTPS** di lingkungan produksi (`URL::forceScheme('https')`) dan `bootstrap/app.php` mengaktifkan `trustProxies(at: '*')` agar deteksi IP pada *Rate Limiter* tetap akurat di balik proxy Railway.

---

## Tautan Repository & Riwayat Tahapan

* **[Organisasi GitHub TakarSaku](https://github.com/TakarSaku)**
* **[Arsip Tahap Pertemuan 10 (Logika PHP Dasar)](https://github.com/TakarSaku/project-akhir-pemwe/tree/main/pertemuan10)**
* **[Arsip Tahap Pertemuan 11 (Auth, Sesi, CSRF & Cookie PHP Natif)](https://github.com/TakarSaku/project-akhir-pemwe/tree/main/pertemuan%2011)**

---

<p align="center">
  <b>TakarSaku © 2026 — Sistem Pengelolaan &amp; Evaluasi Uang Saku Bulanan</b><br>
  Dikembangkan bersama oleh Tim Pengembang TakarSaku
</p>
