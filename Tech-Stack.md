# Tech Stack — Ruang Obat

Versi: 1.4 (2026-11-30) | Rujukan PRD: `PRD.md` v1.3 (FR-08 ANN) | Status: Draft untuk Verifikasi

> Stack final: HTMX / DataTable / Tom Select / Flatpickr langsung dicoret. Select = Preline Advanced
> Select, Date = Preline Advanced Datepicker (Vanilla Calendar Pro). Tabel pakai Alpine + Axios
> custom server-side. Prediksi ANN Backprop **Laravel murni (tanpa package ML baru untuk v1)**.

## 1. Ringkasan

| Lapisan  | Pilihan                                                     |
| :------- | :---------------------------------------------------------- |
| Backend  | Laravel 13 + REST API (`/api/v1`)                           |
| Prediksi | ANN Backprop 12-x-1 Laravel murni (FR-08)                   |
| Frontend | Blade + Tailwind CSS v4 + PrelineUI v5 + AlpineJS + AxiosJS |
| Chart    | ChartJS                                                     |
| Tabel    | Komponen custom `x-data table` (Alpine + Axios)             |

Catatan per lapisan:

- **Backend:** Sanctum, Spatie Permission, Eloquent + transaction row-lock.
- **Prediksi:** Tanpa package ML di v1; training per obat via Queue, fallback MA/morbiditas.
- **Frontend:** Tanpa HTMX/DataTable/TomSelect/Flatpickr langsung. Select = Preline Advanced Select,
  Date = Preline Advanced Datepicker.
- **Chart:** Hanya dashboard Dinas/RS (prediksi AI, stok). Jangan load di Pustu.
- **Tabel:** 2 mode: server + simple, skeleton loading, tanpa reload, styling Preline native.

## 2. Backend — Laravel 13

- PHP 8.4 (mengikat untuk dev & produksi; dinaikkan dari 8.3 pada 2026-11-30), Laravel 13,
  **development/test: SQLite**, **production: MySQL 8 / MariaDB 10.6+ (InnoDB)**. Ekstensi wajib:
  `dom`, `mbstring`, `fileinfo`, `openssl`, `pdo_mysql`, `pdo_sqlite`, `zip`, `intl`, `gd`,
  `opcache`.
- Auth: Sanctum token (API) + session Blade; Google OAuth via Socialite (whitelist email, FR-01);
  2FA TOTP via **Laravel Fortify** (kolom 2FA di tabel `users`, lihat `Database-Schema.md` §3.2).
- RBAC: Spatie Permission + scope `fasilitas_id` (Own / Own+Child / All / IFK). Enforce di Policy +
  query scope. Manajemen user hanya Admin (PRD §4).
- 2FA TOTP: `pragmarx/google2fa` (RFC 6238) — dipakai Fortify secara internal; secret & recovery
  codes terenkripsi at-rest di `users`.
- Transaksi stok (FR-21): DB transaction `SERIALIZABLE` atau `REPEATABLE READ + SELECT FOR UPDATE`
  per baris `(fasilitas, obat, batch, ED, sumber_dana)`. Idempotency-Key per dokumen. Check
  `saldo_base >= 0`.
- Validasi inti: `tipe_penyaluran VIA_IFK vs SELF_MANAGED` (FR-05); block `minta ke IFK` jika
  SELF_MANAGED; SoD `pembuat != penyetuju` PO/opname/LPLPO; ED `YYYY-MM` = hari terakhir bulan.
  Nilai enum teknis selalu Inggris; label Indonesia via `lang/id/enums.php` (lihat
  `Database-Schema.md` §2.1).
- Job/Queue: flagging near-ED/karantina harian, aging In-Transit > 7 hari, agregasi LPLPO, training
  ANN per obat (malam hari).
- API: versioned `/api/v1`, pagination `?page&per_page&sort&q`, error envelope `{message, errors}`,
  rate-limit + audit `who/when/IP/doc-ref/before-after` (retensi 5 thn).
- Ekspor: PDF kop + QR + tanda tangan (dompdf/snappy) + XLSX mentah (maatwebsite/excel) untuk BPK.
  Implementasi: `DocumentExportData` menyusun kolom/format per dokumen, PDF memakai template
  `pdf.document` (landscape, QR dari `bacon/bacon-qr-code`), XLSX memakai `ArraySheetExport`.

### 2.1 Prediksi ANN Backprop — Laravel Murni (FR-08, acuan `journals/`)

Keputusan: **Laravel murni, tanpa package ML tambahan untuk v1.** Alasan: model jurnal kecil
(`12-x-1`) mudah diport ke PHP, gampang diaudit Dinkes, tanpa service Python.

- Referensi wajib:
    - `journals/document.pdf` (KomtekInfo 2025, Kampung Teleng): `12-12-1`, 48 bln (2021–2024),
      70/30, normalisasi `0,1–0,9` sigmoid biner, LR 0,1, 1000 iter, MSE 0,0304, MAPE 3,65% /
      akurasi 96,35% paracetamol (MATLAB).
    - `journals/elektif.v2i1.42.pdf` (ELEKTIF 2024, Parit Rantang): `12-13-1` terbaik, 48 bln
      (2020–2023), SMAPE 6,02% / akurasi 93,98% (4759 vs aktual 4785 Jan 2024). Ada acuan UI login +
      obat masuk/keluar + input hidden/epoch.
    - `journals/fathurrahmad...pdf` (BabyQu 3-3-1, 85,7%) diabaikan untuk obat.
- Spesifikasi port PHP:
    - Input: 12 bulan pemakaian berurutan (sliding window, base unit) → output 1 bulan berikut. Data
      dari LPLPO/kartu stok, bukan input manual.
    - Preprocessing: normalisasi `0,8*(x-min)/(max-min)+0,1`, denormalisasi balik saat prediksi.
      Simpan `min/max` per obat per versi training.
    - Arsitektur default `12-12-1` (fallback `12-13-1` jika MAPE lebih baik di validasi). Aktivasi
      sigmoid biner. LR 0,1, maks 1000 epoch, early-stop jika target error tercapai. Split default
      70/30 (jurnal kedua pakai s.d. 80/20 — configurable).
    - Aturan pakai (mengikat): histori `<12 bln` dilarang pakai ANN → pakai MA 3 bln /
      morbiditas-proxy (FR-08). ANN butuh ≥24–36 bln agar valid seperti jurnal.
    - Output ANN bukan RKO langsung — masuk rumus Juknis `A=(B+C+D)-E` sebagai `B` (stok kerja
      usulan).
- Penyimpanan & audit: tabel
  `forecast_models (obat_id, arsitektur, bobot_json, min_max, mape/smape, mse, versi, trained_at)` +
  `forecast_runs (prediksi, aktual, error)`. Tampilkan grafik konvergensi + regresi + perbandingan
  prediksi vs aktual di dashboard (rujuk GUI MATLAB jurnal).
- Performa: training per obat orde detik, testing milidetik. Wajib via Queue malam hari (366 obat ×
  1000 epoch tidak boleh on-request). Interface `ForecastDriver` disiapkan agar v2 bisa colok
  `rubix/ml` / service Python tanpa ubah PRD.
- Larangan v1: tidak ada package `php-ai/php-ml` (archived), tidak ada microservice Python, tidak
  ada dashboard tren penyakit.

### 2.2 Penyimpanan Lampiran Dokumen

- **Disk privat:** `AttachmentStore` (`app/Services/Storage/AttachmentStore.php`) menyimpan berkas
  di disk `local` (`storage/app/private`), bukan disk publik. Path relatif disimpan di kolom dokumen
  (mis. `bast.signed_file_path`) dan hanya bisa diunduh lewat endpoint API yang melewati Policy.
- **Unggah:** validasi `file|mimes:pdf,jpg,jpeg,png|max:5120` (5 MB). Berkas yatim dihapus bila
  pembuatan dokumen gagal di tengah transaksi.
- **Unduh:** `GET /api/v1/bast/{bast}/signed-file` — Policy `view` BAST berlaku (pengirim &
  penerima), nama berkas disanitasi (`/` dan `\` → `-`).
- **Dipakai:** BAST bertanda tangan (FR-16) dan foto bukti opname (FR-22). Foto opname diunggah per
  baris (`lines.*.photo`) saat draft dibuat/diubah dan diunduh lewat
  `GET /api/v1/stock-opnames/{stock_opname}/lines/{line}/photo`. Foto lama dipertahankan bila baris
  lot yang sama tidak diunggah ulang; foto tak terpakai dihapus saat draft diubah/dihapus.
- Modul lain (SBBK/BA retur/BA pemusnahan) memakai helper yang sama saat ekspor/lampiran
  ditambahkan.

## 3. Frontend - Tanpa HTMX, Tanpa DataTable

### 3.1 Tailwind v4 + PrelineUI v5 (terkonfirmasi kompatibel)

- Tailwind v4 (sintaks `@import "tailwindcss"`, `@source`, `@plugin`) + Preline v5 resmi Tailwind v4
  (instalasi: `npm i preline` + `@tailwindcss/forms`, `@source "./node_modules/preline/dist/*.js"`,
  `@import "./node_modules/preline/variants.css"`).
- PrelineUI untuk modal, drawer, tooltip, badge Traffic-Light (merah <6, kuning 6–12, hijau >12),
  Advanced Select (select), Advanced Datepicker (date).
- Catatan kompatibilitas lama ("pastikan kompatibel") dihapus — v5 = Tailwind v4 resmi.

### 3.2 AlpineJS + AxiosJS (satu-satunya pola request)

- Alpine `x-data` untuk state form/tabel/modal. Axios untuk semua JSON (POST/PUT/PATCH/DELETE + GET
  tabel).
- Jangan campur fetch manual atau HTMX agar tidak double-submit (lindungi ledger immutable FR-21).
- CSRF + Sanctum XSRF untuk Blade; Bearer token untuk klien API eksternal.
- Auth cache: refresh token panjang untuk Pustu putus-sambung (lihat §5).

### 3.3 Tabel Custom + Skeleton, 2 Mode (pengganti DataTable)

- Satu partial Blade `components/data-table.blade.php` dipakai **semua tabel**: stok, kartu stok,
  LPLPO (+sub-unit), SBBK/BAST, PO, penerimaan, permintaan, In-Transit, opname, retur/musnah, RKO,
  forecast models/runs, audit trail, pagu, master besar (obat/KFA, supplier, fasilitas, pengguna).
  Partial skeleton terpisah `components/data-table-skeleton.blade.php`.
- 2 mode mengikat:
    - `mode=server` (>100 baris): pagination/sort/search/filter server (`?page&per_page&sort&q`),
      contoh:
      `GET /api/v1/stocks?fasilitas=X&sumber=DAK&q=paracetamol&sort=ed_asc&page=1&per_page=20`.
    - `mode=simple` (<50 baris, master kecil: sumber dana, satuan, kategori): fetch-all sekali via
      Axios, tetap tanpa reload. Tambah/edit via modal `form-async` → sukses → `unshift/patch` array
      Alpine + toast + tutup modal. Hapus via `confirm-dialog` → `splice`.
- Aturan tanpa reload (mengikat): **tidak ada reload halaman untuk CRUD tabel apapun** — server
  maupun simple semua via Axios + update state Alpine.
- Skeleton (mengikat): `loading=true` → server 5–8 baris (default 8 desktop, 5 mobile), simple 3
  baris mini/opsional. `animate-pulse` ikut lebar `columns` agar tidak layout-shift. Non-interaktif
  (`aria-busy=true`, `pointer-events-none`), bedakan dari `empty` dan `error+retry`. Tanpa
  dependency baru. Prop `default-direction` (default `asc`) dipakai daftar audit yang terbaru di
  atas. Renderer format: `text`, `mono`, `date`, `datetime`, `qty`, `percent`, `currency`,
  `boolean`, `enum`, `badge_ed`, `badge_stock`, `actions`.
- Larangan: tidak ada search/sort client-side untuk dataset > 100 baris; tidak ada jQuery; tidak ada
  spinner fullscreen untuk tabel (pakai skeleton inline).

### 3.4 ChartJS (terbatas)

- Lazy-load via dynamic `import()` hanya di dashboard (prediksi vs realisasi ANN, grafik
  konvergensi/regresi, stok mati, near-ED).
- Halaman operasional Pustu (pemakaian, stok, LPLPO draf) dilarang load ChartJS.

### 3.5 Katalog Reusable Components (mengikat, anti scope-creep)

Satu komponen = 1 file `components/*.blade.php` + `x-data` kecil. Logika stok/RKO/FEFO/ANN tetap di
service Laravel, bukan di frontend. Tanpa modul `rakor`, tanpa `depo-internal (UGD/rawat jalan)`.

Katalog dijaga sebagai daftar per komponen (bukan tabel lebar) supaya mudah dibaca dan di-diff.

**#1 `layouts/app, guest`**

- **File:** `layouts/*.blade.php`
- **Props:** `role, title, charts?`
- **Dipakai:** Semua §4
- **Aturan:** ChartJS hanya bila stack ada; Pustu ringan

**#2 `data-table`**

- **File:** `components/data-table.blade.php` (+ `components/data-table-filter-fields.blade.php`,
  `components/data-table-filter-groups.blade.php`)
- **Props:**
  `endpoint, columns, filters, per-page, mode, filter-mode, filter-columns, filter-panel-width, row-label, row-click-action, confirm-id`
- **Dipakai:** Semua tabel §3.3
- **Aturan:** `server` vs `simple`; tanpa reload; aksi `delete` membuka `confirm-dialog` (#19) lalu
  `DELETE {endpoint}/{id}`, reload (server) atau `splice` (simple). `row-click-action` membuat baris
  dapat diklik/di-Enter dan memancarkan `table-action` dengan aksi tersebut, kecuali klik pada
  tombol/link/input di dalam baris.
- **Filter:** setiap filter memakai `x-inputs.select` (Preline Advanced Select, `hasSearch` otomatis
  bila opsi ≥10). Filter fasilitas memakai remote search (`apiUrl` + `apiFieldsMap`) agar jumlah
  fasilitas besar tetap ringan.
- **`filter-mode`** (default `dropdown`) menentukan penempatan filter:
    - `dropdown` — filter inline di toolbar; sisanya dipindah ke panel "Filter" berbadge + reset
      bila tidak muat. Panel ditutup oleh klik di luar (mengabaikan menu select yang di-portal) atau
      Escape.
    - `modal` — semua filter di dialog `hs-overlay` (`z-[120]`), dibuka tombol Filter. Tombol X dan
      "Tutup" memakai toggle deklaratif `data-hs-overlay` milik Preline, bukan lookup selector.
    - `overlay` — semua filter di **drawer kanan** (`fixed inset-y-0 right-0 z-[70]`) setinggi
      viewport dengan konten bisa di-scroll, backdrop `z-[65]`, dan animasi geser dari kanan
      (`translate-x-full` → `translate-x-0`, dimatikan oleh `motion-reduce`). Scroll halaman dikunci
      selama drawer terbuka. Ditutup oleh backdrop, tombol X/"Tutup", Escape, atau klik di luar.
    - `above-table-toolbar` / `below-table-toolbar` — strip statis di atas toolbar atau di antara
      toolbar dan tabel (tetap tampil saat `mobileCard` menyembunyikan tabel di layar kecil). Nama
      lama `above-table-header` / `below-table-header` masih diterima sebagai alias.
    - Mode non-`dropdown` menampilkan **semua** filter di panel; logika `inlineFilters`/overflow
      hanya berlaku untuk `dropdown`. Nilai tak dikenal jatuh ke `dropdown`.
    - **`filter-columns`** (default `null`) mengatur jumlah kolom grid field filter, nilai 1–4.
      `null` memakai default per mode: panel (modal/overlay) 1 kolom, strip 3 kolom. Lebar dialog
      modal ikut menyesuaikan (`max-w-md` … `max-w-6xl`).
    - **`filter-panel-width`** (default `28rem`) mengatur lebar drawer mode `overlay` lewat CSS
      variable `--dt-filter-panel-width` + kelas `sm:w-[min(var(--dt-filter-panel-width),100vw)]`.
      Di bawah breakpoint `sm` drawer selalu `w-full` agar menyesuaikan layar kecil. Nilai
      disanitasi ke pola `angka + rem|em|px|vw|%`; nilai lain jatuh ke `28rem`.
    - **Grup filter:** `filters` menerima daftar datar (bentuk lama) **atau** daftar grup
      `['columns' => 2, 'filters' => [...]]`. Tiap grup dirender sebagai satu grid dengan jumlah
      kolomnya sendiri lewat `components/data-table-filter-groups.blade.php`; item datar yang
      berurutan otomatis digabung menjadi satu grup implisit. Presedensi kolom: `columns` grup →
      `filter-columns` → default per mode. Grup/grup implisit ditandai `data-filter-group` +
      `data-filter-columns`.
    - **`colSpan`** per filter (1–4) membuat field memakan beberapa kolom, mis. rentang tanggal.
      Nilai di-clamp ke jumlah kolom grupnya. Pada mode `dropdown`, grup dan `colSpan` diabaikan
      karena `layoutToolbar()` memindahkan item satu per satu ke panel overflow satu kolom.
    - **z-index:** select mem-portal dropdown ke `window` (`z-[110]` default), sehingga di dalam
      modal dinaikkan ke `z-[140]` dan datepicker ke `z-[130]`; overlay memakai `z-[80]`.

**#3 `data-table-skeleton`**

- **File:** `components/data-table-skeleton.blade.php`
- **Props:** `rows, columns`
- **Dipakai:** Kedua mode §3.3
- **Aturan:** Server 5–8, simple 3 mini; `aria-busy`

**#4 `form-async`**

- **File:** `components/form-async.blade.php` + Preline modal
- **Props:** `action, method, idempotency-key`
- **Dipakai:** Semua mutasi FR-21 + master kecil
- **Aturan:** Anti double-submit; sukses → update array + toast

**#5 `inputs/*` + Preline Select/Date/Number/Combo/PIN/File**

- **File:** `components/inputs/*.blade.php` + plugin Preline
- **Props:** `name, value, error, sumber` + `hasSearch`/range
- **Dipakai:** FR-05/06/13 + semua date/select
- **Aturan:** Kontrol satu baris memakai skala dimensi `sm` (32px), `md` (40px), dan `lg` (48px);
  default `md`. Berlaku pada button, text/email/password, select, date, number, rupiah, combobox,
  strong password, dan file-picker. Input PIN memakai kotak persegi per skala; textarea, checkbox,
  radio, switch, dan upload Dropzone mempertahankan dimensi sesuai fungsinya. Number integer memakai
  `variant="default|horizontal|compact"` (default `horizontal`) hanya untuk susunan kontrol; `size`
  mengatur tinggi, termasuk variant `compact`. `full-width` dipakai di baris dokumen. Date = Preline
  Advanced Datepicker; select = Advanced Select (`option <10` → `hasSearch:false`,
  `dropdownScope:"window"`); strong password = Preline Strong Password; file upload = Dropzone.
  Base-unit tolak pecahan; ED akhir bulan

**#6 `tabs`**

- **File:** `components/tabs.blade.php` + `components/tabs/panel.blade.php` + Preline `HSTabs`
- **Props:**
  `id, tabs[{key,label,icon?,badge?,disabled?}], variant, orientation, align, scrollable, equal-width, selected, label`
- **Slot:** `<x-tabs.panel tab="key">...</x-tabs.panel>`; alur Preline mengelola panel aktif
- **Varian:** `underline` (default), `underline-bar`, `segmented`, `card`; alignment
  `start|center|end`, orientasi `horizontal|vertical`, scroll horizontal, equal-width
- **Aturan:** ID tab dan panel unik per instance; struktur ARIA + `data-hs-tab`; plugin Tabs diimpor
  secara eksplisit; label UI lewat `lang/id`; hover-triggered dan native select mobile tidak
  termasuk

**#7 `badge-ed`**

- **File:** `components/badge-ed.blade.php`
- **Props:** `ed-date`
- **Dipakai:** FR-15/20
- **Aturan:** Merah <6 / kuning 6–12 / hijau >12

**#8 `badge-stock`**

- **File:** `components/badge-stock.blade.php`
- **Props:** `saldo, minimum`
- **Dipakai:** FR-20
- **Aturan:** aman/menipis/habis/mati/overstock

**#9 `doc-header`**

- **File:** `components/doc-header.blade.php`
- **Props:** `kop, nomor/tahun, qr, status`
- **Dipakai:** PO/SBBK/BAST/LPLPO/RKO/BA
- **Aturan:** Status `draft`→`sent` (label ID via enums.php) + In-Transit aging

**#10 `stock-picker-fefo`**

- **File:** `components/stock-picker-fefo.blade.php`
- **Props:** `obat, batches(ED asc), alasan?`
- **Dipakai:** FR-15/BR-02
- **Aturan:** Default ED terdekat; override + approve

**#11 `lplpo-sheet`**

- **File:** `components/lplpo-sheet.blade.php`
- **Props:** `gudang, sub-units[], lines, showGranted, grantedEditable`
- **Dipakai:** FR-18/19
- **Aturan:** Gudang + sum(eksternal); excl. In-Transit. Saat approver, kolom **Pemberian** menjadi
  input (`data-granted`, `data-line-id`); setelah approve ditampilkan read-only. Total pemberian
  ikut footer.

**#12 `receive-check`**

- **File:** `components/receive-check.blade.php`
- **Props:** `sbbk, faktur`
- **Dipakai:** FR-12/16
- **Aturan:** Penuh/parsial + BA selisih → susut-kirim

**#13 `opname-form`**

- **File:** `components/opname-form.blade.php`
- **Props:** `selisih, alasan*, foto?`
- **Dipakai:** FR-22/BR-06
- **Aturan:** Alasan wajib; pending→approve PKM

**#14 `pagu-meter`**

- **File:** `components/pagu-meter.blade.php`
- **Props:** `pagu, committed, actual`
- **Dipakai:** FR-11
- **Aturan:** Warning split-PO <7 hari

**#15 `forecast-card`**

- **File:** `components/forecast-card.blade.php`
- **Props:** `12 bln, arsitektur, mape`
- **Dipakai:** FR-08 ANN §2.1
- **Aturan:** Training queue; <12 bln block

**#16 `confirm-approve`**

- **File:** `components/confirm-approve.blade.php`
- **Props:** `maker, checker`
- **Dipakai:** SoD PO/opname/LPLPO/musnah
- **Aturan:** Pembuat ≠ penyetuju

**#17 `empty/toast`**

- **File:** `components/feedback.blade.php`
- **Props:** `type, message`
- **Dipakai:** Global
- **Aturan:** Ringan, tanpa lib baru

**#18 `line-items`**

- **File:** `components/line-items.blade.php` + `line-items.js`
- **Props:** `title, columns, initial, error-prefix, min-rows`
- **Dipakai:** PO/Penerimaan/RKO/permintaan/SBBK
- **Aturan:** Baris dinamis; `select`/`async-select`/`lot` memakai Preline lewat `x-preline` (opsi
  berubah per baris: `dependsOn` + endpoint `:value`), `lot` mengambil batch dari
  `/api/v1/stock-lots` memakai konteks `setContext({facility_id, fund_source_id})`, opsi kosong =
  FEFO otomatis, `sync` menyalin `expired_date`/`unit_cost`, dan `showWhen` menampilkan kolom alasan
  override hanya saat batch eksplisit dipilih; `number` memakai `x-inputs.number` (Preline Input
  Number, integer, `variant="horizontal"` default + `size="md"` + `full-width` agar sejajar kontrol
  lain), `currency` memakai `x-inputs.rupiah` (integer, pemisah ribuan),
  `text`/`date`/`month`/`computed` tetap native; `month` untuk ED `YYYY-MM`; `computed` mendukung
  `product` (perkalian) dan `difference` (selisih dua kolom) dengan format
  `qty`/`signed_qty`/`money`; kolom `photo` menerima berkas per baris lewat `setFile()` (dipakai
  foto bukti opname); `sync` + `syncDefaults` menyalin atribut opsi terpilih ke kolom baris lain
  (mis. `qty_in_base` kemasan untuk qty base computed, `system_qty_base` untuk opname); `setRows()`
  mengganti seluruh baris untuk prefill dokumen; error server dipetakan lewat `formErrors`
  (`x-effect` dari scope induk) + `errorId` untuk `aria-describedby`; total otomatis

**#19 `preline-bind` (`x-preline`)**

- **File:** `resources/js/components/preline-bind.js`
- **Props:** `x-preline:select|datepicker|combobox|input-number|dropdown`; select:
  `{ config, options, value, label, error, errorId }`; input-number: `{ config, value, set }`
- **Dipakai:** Form/baris dinamis hasil `x-for`/`x-if`/`x-html`
- **Aturan:** Init plugin Preline untuk node di luar auto-init `load`; `cleanup` Alpine memanggil
  `destroy()`; dropdown `dropdownScope:"window"` dibersihkan manual; select menjadi pemilik opsi
  (`addOption`/`removeOption` + `setValue`); input-number menyinkronkan integer lewat event
  `change.hs.inputNumber` (nilai dinormalkan Preline, tombol +/- tetap milik Preline); `config`
  diteruskan ke konstruktor agar tidak bergantung urutan `x-bind`

Aturan Preline × DOM dinamis: plugin Preline hanya auto-init sekali saat `load`. Node yang dibuat
`x-for`/`x-if`/`x-html` wajib memakai `x-preline:<plugin>` (#18). Markup Preline lewat `x-html`
hanya boleh berasal dari string yang sudah di-escape — Alpine tetap meng-init directive-nya karena
memanggil `initTree` setelah injeksi. Select dinamis memakai mode ekspresi (`options`/`value`)
sehingga opsi tidak dirender lewat `x-for` di dalam `<select>`; config bersama dibangun
`preline_select_config()`. Input angka dinamis memakai `x-inputs.number` dengan mode
`{ config, value, set }` (integer); input rupiah memakai `x-inputs.rupiah` / `x-modelable`.

**#20 `confirm-dialog`**

- **File:** `components/confirm-dialog.blade.php` + `resources/js/components/confirm-dialog.js`
- **Props:** `id, title, confirm-label, cancel-label`
- **Dipakai:** Aksi destruktif tabel master (`data-table`), siap dipakai hapus draft PO/penerimaan
- **Aturan:** Preline overlay global di `layouts/app`; pemanggil mengirim
  `ask({ title, message, confirmLabel, task })` lewat `window.Alpine.$data(el)`; dialog mengelola
  fokus, spinner, dan error (422/403 tampil inline + toast); tidak melakukan HTTP sendiri; teks
  tombol dari `components.confirm_dialog` + `js.confirm`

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
  components/{receive-check,opname-form,pagu-meter,forecast-card,confirm-approve,confirm-dialog}.blade.php
  components/inputs/*.blade.php
  pages/{dinas,rs,puskesmas,pustu}/...
  pages/dashboard/forecast.blade.php  # grafik konvergensi + regresi + prediksi vs aktual (rujuk GUI jurnal)
```

## 5. NFR Mapping (PRD §7)

- Pustu: halaman <500KB, TTI <5 dtk di 3G, cache baca 24 jam + antre kirim, Lighthouse ≥80 (3G
  throttling).
- Keamanan: TLS 1.2+, HSTS, OAuth state+PKCE, lockout 5×, idle 15 mnt (10–30 configurable).
- Uji wajib: 50 konkurensi potong stok sama (tanpa race/negatif); cek `SELECT FOR UPDATE` +
  idempotency.

## 6. Yang Dicoret (eksplisit)

- HTMX: dicoret 2026-11-30 — hindari dua pola request.
- DataTable/jQuery: dicoret 2026-11-30 — berat untuk Pustu, ganti komponen Alpine custom di §3.3.
- Tom Select: dicoret 2026-11-30 — diganti Preline Advanced Select (native, `hasSearch`, remote +
  infinite scroll, dalam modal).
- Flatpickr langsung: dicoret 2026-11-30 — diganti Preline Advanced Datepicker (Vanilla Calendar
  Pro + lodash).

## 7. Lock Versi (isi saat init)

- Platform: `php: ^8.4` + `config.platform.php: 8.4.12` (dikunci 2026-11-30 mengikuti patch PHP
  8.4.12 di dev & produksi; naikkan bila server memakai patch lebih baru).
- Produksi: `laravel/framework: ^13.0`, `laravel/sanctum: ^4.5`, `laravel/fortify: ^1.44`,
  `laravel/socialite: ^5.33`, `spatie/laravel-permission: ^8.5`, `pragmarx/google2fa: ^9.1`,
  `bacon/bacon-qr-code: ^3.1` (QR 2FA + QR dokumen, renderer SVG tanpa GD),
  `maatwebsite/excel: ^4.0` (XLSX BPK), `barryvdh/laravel-dompdf: ^3.1` (PDF kop + QR).
- Dev: `pestphp/pest: ^5.3` + `pestphp/pest-plugin-laravel: ^5.0` (butuh PHP 8.4),
  `larastan/larastan: ^3.15` (level 6), `laravel/pint: ^1.32`, `laravel/pail: ^1.3`,
  `laravel/boost: ^2.10` (MCP: `php artisan boost:mcp`, terdaftar di `opencode.json` sebagai server
  `laravel-boost`).
- Terpasang & terverifikasi 2026-11-30: Laravel 13.44.1, Vite 7, Tailwind 4.3.5, Preline 5.1.0,
  Alpine 3.17.5, Chart.js 4.6.2, Pest 5.3.7. Bundle `app.js` 669 kB (gzip 194 kB) dengan Preline
  per-plugin (`overlay`, `dropdown`, `select`, `datepicker`, `toggle-password`, `strong-password`,
  `file-upload`, `input-number`, `pin-input`, `combobox`) + lodash global + Floating UI + Dropzone;
  plugin lain ditambahkan saat halamannya dibangun, bukan `import 'preline'` penuh (546 kB).
  `vite.config.js` menimpa flag `sideEffects` Preline agar plugin auto-init tidak ter-tree-shake.
- Ditolak eksplisit: `simplesoftwareio/simple-qrcode` (butuh `bacon/bacon-qr-code ^2.0`, bentrok
  dengan Fortify 1.44 `^3.0`); `knplabs/knp-snappy` (butuh binary wkhtmltopdf);
  `spatie/laravel-activitylog` (audit FR-04 pakai tabel `audit_logs` sendiri);
  `spatie/laravel-query-builder` (cukup scope Eloquent); `laravel/horizon` ditunda (queue database
  dulu).
- Tanpa package ML baru untuk ANN v1 (PHP murni, lihat §2.1). Opsi v2: `rubix/ml` atau service
  Python (belum di-lock).
- `tailwindcss: ^4.3`, `preline: ^5.1` (terkonfirmasi Tailwind v4: `@import "tailwindcss"`,
  `@source`, `@plugin "@tailwindcss/forms"`), `@tailwindcss/forms: ^0.5`,
  `vanilla-calendar-pro: ^3.4`, `lodash: ^4.18`, `@floating-ui/dom: ^1.8` (dropdown select di luar
  overflow), `dropzone: ^6.0` (file upload), `alpinejs: ^3.17`, `axios: ^1.21`, `chart.js: ^4.6`
  (lazy)
