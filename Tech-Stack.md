# Tech Stack — Ruang Obat

Versi: 1.4 (2026-11-30) | Rujukan PRD: `PRD.md` v1.3 (FR-08 ANN) | Status: Draft untuk Verifikasi

> Stack final: HTMX / DataTable / Tom Select / Flatpickr langsung dicoret. Select = Preline Advanced Select, Date = Preline Advanced Datepicker (Vanilla Calendar Pro). Tabel pakai Alpine + Axios custom server-side. Prediksi ANN Backprop **Laravel murni (tanpa package ML baru untuk v1)**.

## 1. Ringkasan

| Lapisan  | Pilihan                                                     | Keterangan                                                                                                              |
| :------- | :---------------------------------------------------------- | :---------------------------------------------------------------------------------------------------------------------- |
| Backend  | Laravel 13 + REST API (`/api/v1`)                           | Sanctum, Spatie Permission, Eloquent + transaction row-lock                                                             |
| Prediksi | ANN Backprop 12-x-1 Laravel murni (FR-08)                   | Tanpa package ML di v1; training per obat via Queue, fallback MA/morbiditas                                             |
| Frontend | Blade + Tailwind CSS v4 + PrelineUI v5 + AlpineJS + AxiosJS | Tanpa HTMX/DataTable/TomSelect/Flatpickr langsung. Select = Preline Advanced Select, Date = Preline Advanced Datepicker |
| Chart    | ChartJS                                                     | Hanya dashboard Dinas/RS (prediksi AI, stok). Jangan load di Pustu                                                      |
| Tabel    | Komponen custom `x-data table` (Alpine + Axios)             | 2 mode: server + simple, skeleton loading, tanpa reload, styling Preline native                                         |

## 2. Backend — Laravel 13

- PHP 8.4 (mengikat untuk dev & produksi; dinaikkan dari 8.3 pada 2026-11-30), Laravel 13, **development/test: SQLite**, **production: MySQL 8 / MariaDB 10.6+ (InnoDB)**. Ekstensi wajib: `dom`, `mbstring`, `fileinfo`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `zip`, `intl`, `gd`, `opcache`.
- Auth: Sanctum token (API) + session Blade; Google OAuth via Socialite (whitelist email, FR-01); 2FA TOTP via **Laravel Fortify** (kolom 2FA di tabel `users`, lihat `Database-Schema.md` §3.2).
- RBAC: Spatie Permission + scope `fasilitas_id` (Own / Own+Child / All / IFK). Enforce di Policy + query scope. Manajemen user hanya Admin (PRD §4).
- 2FA TOTP: `pragmarx/google2fa` (RFC 6238) — dipakai Fortify secara internal; secret & recovery codes terenkripsi at-rest di `users`.
- Transaksi stok (FR-21): DB transaction `SERIALIZABLE` atau `REPEATABLE READ + SELECT FOR UPDATE` per baris `(fasilitas, obat, batch, ED, sumber_dana)`. Idempotency-Key per dokumen. Check `saldo_base >= 0`.
- Validasi inti: `tipe_penyaluran VIA_IFK vs SELF_MANAGED` (FR-05); block `minta ke IFK` jika SELF_MANAGED; SoD `pembuat != penyetuju` PO/opname/LPLPO; ED `YYYY-MM` = hari terakhir bulan. Nilai enum teknis selalu Inggris; label Indonesia via `lang/id/enums.php` (lihat `Database-Schema.md` §2.1).
- Job/Queue: flagging near-ED/karantina harian, aging In-Transit > 7 hari, agregasi LPLPO, training ANN per obat (malam hari).
- API: versioned `/api/v1`, pagination `?page&per_page&sort&q`, error envelope `{message, errors}`, rate-limit + audit `who/when/IP/doc-ref/before-after` (retensi 5 thn).
- Ekspor: PDF kop + QR + tanda tangan (dompdf/snappy) + XLSX mentah (maatwebsite/excel) untuk BPK.

### 2.1 Prediksi ANN Backprop — Laravel Murni (FR-08, acuan `journals/`)

Keputusan: **Laravel murni, tanpa package ML tambahan untuk v1.** Alasan: model jurnal kecil (`12-x-1`) mudah diport ke PHP, gampang diaudit Dinkes, tanpa service Python.

- Referensi wajib:
    - `journals/document.pdf` (KomtekInfo 2025, Kampung Teleng): `12-12-1`, 48 bln (2021–2024), 70/30, normalisasi `0,1–0,9` sigmoid biner, LR 0,1, 1000 iter, MSE 0,0304, MAPE 3,65% / akurasi 96,35% paracetamol (MATLAB).
    - `journals/elektif.v2i1.42.pdf` (ELEKTIF 2024, Parit Rantang): `12-13-1` terbaik, 48 bln (2020–2023), SMAPE 6,02% / akurasi 93,98% (4759 vs aktual 4785 Jan 2024). Ada acuan UI login + obat masuk/keluar + input hidden/epoch.
    - `journals/fathurrahmad...pdf` (BabyQu 3-3-1, 85,7%) diabaikan untuk obat.
- Spesifikasi port PHP:
    - Input: 12 bulan pemakaian berurutan (sliding window, base unit) → output 1 bulan berikut. Data dari LPLPO/kartu stok, bukan input manual.
    - Preprocessing: normalisasi `0,8*(x-min)/(max-min)+0,1`, denormalisasi balik saat prediksi. Simpan `min/max` per obat per versi training.
    - Arsitektur default `12-12-1` (fallback `12-13-1` jika MAPE lebih baik di validasi). Aktivasi sigmoid biner. LR 0,1, maks 1000 epoch, early-stop jika target error tercapai. Split default 70/30 (jurnal kedua pakai s.d. 80/20 — configurable).
    - Aturan pakai (mengikat): histori `<12 bln` dilarang pakai ANN → pakai MA 3 bln / morbiditas-proxy (FR-08). ANN butuh ≥24–36 bln agar valid seperti jurnal.
    - Output ANN bukan RKO langsung — masuk rumus Juknis `A=(B+C+D)-E` sebagai `B` (stok kerja usulan).
- Penyimpanan & audit: tabel `forecast_models (obat_id, arsitektur, bobot_json, min_max, mape/smape, mse, versi, trained_at)` + `forecast_runs (prediksi, aktual, error)`. Tampilkan grafik konvergensi + regresi + perbandingan prediksi vs aktual di dashboard (rujuk GUI MATLAB jurnal).
- Performa: training per obat orde detik, testing milidetik. Wajib via Queue malam hari (366 obat × 1000 epoch tidak boleh on-request). Interface `ForecastDriver` disiapkan agar v2 bisa colok `rubix/ml` / service Python tanpa ubah PRD.
- Larangan v1: tidak ada package `php-ai/php-ml` (archived), tidak ada microservice Python, tidak ada dashboard tren penyakit.

## 3. Frontend — Tanpa HTMX, Tanpa DataTable

### 3.1 Tailwind v4 + PrelineUI v5 (terkonfirmasi kompatibel)

- Tailwind v4 (sintaks `@import "tailwindcss"`, `@source`, `@plugin`) + Preline v5 resmi Tailwind v4 (instalasi: `npm i preline` + `@tailwindcss/forms`, `@source "./node_modules/preline/dist/*.js"`, `@import "./node_modules/preline/variants.css"`).
- PrelineUI untuk modal, drawer, tooltip, badge Traffic-Light (merah <6, kuning 6–12, hijau >12), Advanced Select (select), Advanced Datepicker (date).
- Catatan kompatibilitas lama ("pastikan kompatibel") dihapus — v5 = Tailwind v4 resmi.

### 3.2 AlpineJS + AxiosJS (satu-satunya pola request)

- Alpine `x-data` untuk state form/tabel/modal. Axios untuk semua JSON (POST/PUT/PATCH/DELETE + GET tabel).
- Jangan campur fetch manual atau HTMX agar tidak double-submit (lindungi ledger immutable FR-21).
- CSRF + Sanctum XSRF untuk Blade; Bearer token untuk klien API eksternal.
- Auth cache: refresh token panjang untuk Pustu putus-sambung (lihat §5).

### 3.3 Tabel Custom + Skeleton, 2 Mode (pengganti DataTable)

- Satu partial Blade `components/data-table.blade.php` dipakai **semua tabel**: stok, kartu stok, LPLPO (+sub-unit), SBBK/BAST, PO, penerimaan, permintaan, In-Transit, opname, retur/musnah, RKO, forecast models/runs, audit trail, pagu, master besar (obat/KFA, supplier, fasilitas, pengguna). Partial skeleton terpisah `components/data-table-skeleton.blade.php`.
- 2 mode mengikat:
    - `mode=server` (>100 baris): pagination/sort/search/filter server (`?page&per_page&sort&q`), contoh: `GET /api/v1/stocks?fasilitas=X&sumber=DAK&q=paracetamol&sort=ed_asc&page=1&per_page=20`.
    - `mode=simple` (<50 baris, master kecil: sumber dana, satuan, kategori): fetch-all sekali via Axios, tetap tanpa reload. Tambah/edit via modal `form-async` → sukses → `unshift/patch` array Alpine + toast + tutup modal. Hapus via `confirm-approve` → `splice`.
- Aturan tanpa reload (mengikat): **tidak ada reload halaman untuk CRUD tabel apapun** — server maupun simple semua via Axios + update state Alpine.
- Skeleton (mengikat): `loading=true` → server 5–8 baris (default 8 desktop, 5 mobile), simple 3 baris mini/opsional. `animate-pulse` ikut lebar `columns` agar tidak layout-shift. Non-interaktif (`aria-busy=true`, `pointer-events-none`), bedakan dari `empty` dan `error+retry`. Tanpa dependency baru.
- Larangan: tidak ada search/sort client-side untuk dataset > 100 baris; tidak ada jQuery; tidak ada spinner fullscreen untuk tabel (pakai skeleton inline).

### 3.4 ChartJS (terbatas)

- Lazy-load via dynamic `import()` hanya di dashboard (prediksi vs realisasi ANN, grafik konvergensi/regresi, stok mati, near-ED).
- Halaman operasional Pustu (pemakaian, stok, LPLPO draf) dilarang load ChartJS.

### 3.5 Katalog Reusable Components (mengikat, anti scope-creep)

Satu komponen = 1 file `components/*.blade.php` + `x-data` kecil. Logika stok/RKO/FEFO/ANN tetap di service Laravel, bukan di frontend. Tanpa modul `rakor`, tanpa `depo-internal (UGD/rawat jalan)`.

| #   | Nama                                                   | File                                                | Props / API                                       | Dipakai (PRD)                     | Aturan                                                                                                                                                                                                                                                                                                                                                                                              |
| :-- | :----------------------------------------------------- | :-------------------------------------------------- | :------------------------------------------------ | :-------------------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | `layouts/app, guest`                                   | `layouts/*.blade.php`                               | `role, title, charts?`                            | Semua §4                          | ChartJS hanya bila stack ada; Pustu ringan                                                                                                                                                                                                                                                                                                                                                          |
| 2   | `data-table`                                           | `components/data-table.blade.php`                   | `endpoint, columns, filters, per-page, mode`      | Semua tabel §3.3                  | `server` vs `simple`; tanpa reload                                                                                                                                                                                                                                                                                                                                                                  |
| 3   | `data-table-skeleton`                                  | `components/data-table-skeleton.blade.php`          | `rows, columns`                                   | Kedua mode §3.3                   | Server 5–8, simple 3 mini; `aria-busy`                                                                                                                                                                                                                                                                                                                                                              |
| 4   | `form-async`                                           | `components/form-async.blade.php` + Preline modal   | `action, method, idempotency-key`                 | Semua mutasi FR-21 + master kecil | Anti double-submit; sukses → update array + toast                                                                                                                                                                                                                                                                                                                                                   |
| 5   | `inputs/*` + Preline Select/Date/Number/Combo/PIN/File | `components/inputs/*.blade.php` + plugin Preline    | `name, value, error, sumber` + `hasSearch`/range  | FR-05/06/13 + semua date/select   | Teks/email/password/textarea/checkbox/radio/switch, select, date, number compact, combobox, PIN, strong password, file upload (default, input-style, avatar). Date = Preline Advanced Datepicker; select = Advanced Select (`option <10` → `hasSearch:false`, `dropdownScope:"window"`); strong password = Preline Strong Password; file upload = Dropzone. Base-unit tolak pecahan; ED akhir bulan |
| 6   | `badge-ed`                                             | `components/badge-ed.blade.php`                     | `ed-date`                                         | FR-15/20                          | Merah <6 / kuning 6–12 / hijau >12                                                                                                                                                                                                                                                                                                                                                                  |
| 7   | `badge-stock`                                          | `components/badge-stock.blade.php`                  | `saldo, minimum`                                  | FR-20                             | aman/menipis/habis/mati/overstock                                                                                                                                                                                                                                                                                                                                                                   |
| 8   | `doc-header`                                           | `components/doc-header.blade.php`                   | `kop, nomor/tahun, qr, status`                    | PO/SBBK/BAST/LPLPO/RKO/BA         | Status `draft`→`sent` (label ID via enums.php) + In-Transit aging                                                                                                                                                                                                                                                                                                                                   |
| 9   | `stock-picker-fefo`                                    | `components/stock-picker-fefo.blade.php`            | `obat, batches(ED asc), alasan?`                  | FR-15/BR-02                       | Default ED terdekat; override + approve                                                                                                                                                                                                                                                                                                                                                             |
| 10  | `lplpo-sheet`                                          | `components/lplpo-sheet.blade.php`                  | `gudang, sub-units[]`                             | FR-18/19                          | Gudang + sum(eksternal); excl. In-Transit                                                                                                                                                                                                                                                                                                                                                           |
| 11  | `receive-check`                                        | `components/receive-check.blade.php`                | `sbbk, faktur`                                    | FR-12/16                          | Penuh/parsial + BA selisih → susut-kirim                                                                                                                                                                                                                                                                                                                                                            |
| 12  | `opname-form`                                          | `components/opname-form.blade.php`                  | `selisih, alasan*, foto?`                         | FR-22/BR-06                       | Alasan wajib; pending→approve PKM                                                                                                                                                                                                                                                                                                                                                                   |
| 13  | `pagu-meter`                                           | `components/pagu-meter.blade.php`                   | `pagu, committed, actual`                         | FR-11                             | Warning split-PO <7 hari                                                                                                                                                                                                                                                                                                                                                                            |
| 14  | `forecast-card`                                        | `components/forecast-card.blade.php`                | `12 bln, arsitektur, mape`                        | FR-08 ANN §2.1                    | Training queue; <12 bln block                                                                                                                                                                                                                                                                                                                                                                       |
| 15  | `confirm-approve`                                      | `components/confirm-approve.blade.php`              | `maker, checker`                                  | SoD PO/opname/LPLPO/musnah        | Pembuat ≠ penyetuju                                                                                                                                                                                                                                                                                                                                                                                 |
| 16  | `empty/toast`                                          | `components/feedback.blade.php`                     | `type, message`                                   | Global                            | Ringan, tanpa lib baru                                                                                                                                                                                                                                                                                                                                                                              |
| 17  | `line-items`                                           | `components/line-items.blade.php` + `line-items.js` | `title, columns, initial, error-prefix, min-rows` | PO/Penerimaan/RKO                 | Baris dinamis; kontrol native karena Preline tidak menjangkau `x-for`; kolom `select`/`async-select` (`dependsOn` + endpoint `:value`), `number`, `text`, `date`, `computed` + total                                                                                                                                                                                                                |

## 4. Struktur Repo yang Disarankan

```
backend-laravel/  # atau root Laravel saat ini
  app/Http/Controllers/Api/V1/{Auth,Rko,Po,Receipt,Request,Distribution,Lplpo,Stock,Opname,Master,Forecast}.php
  app/Policies/ + app/Services/{SoCalculator,FefoPicker,BudgetLocker,AnnForecaster,ForecastDriver}
  app/Jobs/{TrainDrugModels,FlagNearEd,AgeInTransit}
  database/migrations/*_stocks_ledgers_in_transit_forecast_models_runs.php
resources/views/
  layouts/{app,guest}.blade.php
  components/{data-table,data-table-skeleton,form-async,feedback}.blade.php
  components/{badge-ed,badge-stock,doc-header,stock-picker-fefo,lplpo-sheet}.blade.php
  components/{receive-check,opname-form,pagu-meter,forecast-card,confirm-approve}.blade.php
  components/inputs/*.blade.php
  pages/{dinas,rs,puskesmas,pustu}/...
  pages/dashboard/forecast.blade.php  # grafik konvergensi + regresi + prediksi vs aktual (rujuk GUI jurnal)
```

## 5. NFR Mapping (PRD §7)

- Pustu: halaman <500KB, TTI <5 dtk di 3G, cache baca 24 jam + antre kirim, Lighthouse ≥80 (3G throttling).
- Keamanan: TLS 1.2+, HSTS, OAuth state+PKCE, lockout 5×, idle 15 mnt (10–30 configurable).
- Uji wajib: 50 konkurensi potong stok sama (tanpa race/negatif); cek `SELECT FOR UPDATE` + idempotency.

## 6. Yang Dicoret (eksplisit)

- HTMX: dicoret 2026-11-30 — hindari dua pola request.
- DataTable/jQuery: dicoret 2026-11-30 — berat untuk Pustu, ganti komponen Alpine custom di §3.3.
- Tom Select: dicoret 2026-11-30 — diganti Preline Advanced Select (native, `hasSearch`, remote + infinite scroll, dalam modal).
- Flatpickr langsung: dicoret 2026-11-30 — diganti Preline Advanced Datepicker (Vanilla Calendar Pro + lodash).

## 7. Lock Versi (isi saat init)

- Platform: `php: ^8.4` + `config.platform.php: 8.4.12` (dikunci 2026-11-30 mengikuti patch PHP 8.4.12 di dev & produksi; naikkan bila server memakai patch lebih baru).
- Produksi: `laravel/framework: ^13.0`, `laravel/sanctum: ^4.5`, `laravel/fortify: ^1.44`, `laravel/socialite: ^5.33`, `spatie/laravel-permission: ^8.5`, `pragmarx/google2fa: ^9.1`, `bacon/bacon-qr-code: ^3.1` (QR 2FA + QR dokumen, renderer SVG tanpa GD), `maatwebsite/excel: ^4.0` (XLSX BPK), `barryvdh/laravel-dompdf: ^3.1` (PDF kop + QR).
- Dev: `pestphp/pest: ^5.3` + `pestphp/pest-plugin-laravel: ^5.0` (butuh PHP 8.4), `larastan/larastan: ^3.15` (level 6), `laravel/pint: ^1.32`, `laravel/pail: ^1.3`, `laravel/boost: ^2.10` (MCP: `php artisan boost:mcp`, terdaftar di `opencode.json` sebagai server `laravel-boost`).
- Terpasang & terverifikasi 2026-11-30: Laravel 13.44.1, Vite 7, Tailwind 4.3.5, Preline 5.1.0, Alpine 3.17.5, Chart.js 4.6.2, Pest 5.3.7. Bundle `app.js` 669 kB (gzip 194 kB) dengan Preline per-plugin (`overlay`, `dropdown`, `select`, `datepicker`, `toggle-password`, `strong-password`, `file-upload`, `input-number`, `pin-input`, `combobox`) + lodash global + Floating UI + Dropzone; plugin lain ditambahkan saat halamannya dibangun, bukan `import 'preline'` penuh (546 kB). `vite.config.js` menimpa flag `sideEffects` Preline agar plugin auto-init tidak ter-tree-shake.
- Ditolak eksplisit: `simplesoftwareio/simple-qrcode` (butuh `bacon/bacon-qr-code ^2.0`, bentrok dengan Fortify 1.44 `^3.0`); `knplabs/knp-snappy` (butuh binary wkhtmltopdf); `spatie/laravel-activitylog` (audit FR-04 pakai tabel `audit_logs` sendiri); `spatie/laravel-query-builder` (cukup scope Eloquent); `laravel/horizon` ditunda (queue database dulu).
- Tanpa package ML baru untuk ANN v1 (PHP murni, lihat §2.1). Opsi v2: `rubix/ml` atau service Python (belum di-lock).
- `tailwindcss: ^4.3`, `preline: ^5.1` (terkonfirmasi Tailwind v4: `@import "tailwindcss"`, `@source`, `@plugin "@tailwindcss/forms"`), `@tailwindcss/forms: ^0.5`, `vanilla-calendar-pro: ^3.4`, `lodash: ^4.18`, `@floating-ui/dom: ^1.8` (dropdown select di luar overflow), `dropzone: ^6.0` (file upload), `alpinejs: ^3.17`, `axios: ^1.21`, `chart.js: ^4.6` (lazy)
