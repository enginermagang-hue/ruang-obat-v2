# AGENTS.md — Ruang Obat

## Konteks

Sistem manajemen logistik & stok obat berjenjang: Dinas Kesehatan (Gudang IFK), Rumah Sakit (IFRS),
Puskesmas Induk, dan Puskesmas Pembantu (Pustu).

Dokumen sumber kebenaran:

- `PRD.md` — kebutuhan fungsional, RBAC, aturan bisnis
- `Tech-Stack.md` — stack, pola frontend, katalog komponen
- `Database-Schema.md` — skema tabel, enum, aturan integritas
- `ROADMAP.md` — papan status & backlog

Bila kode bertentangan dengan dokumen, **dokumen menang** — atau perbarui dokumen lebih dulu, baru
kode.

## Perintah

- `npm run markdown:format` — format semua markdown (Prettier).
- `npm run markdown:check` — verifikasi format; wajib lolos sebelum menyatakan selesai.

Perintah Laravel (Laravel 13, PHP 8.4):

- `php artisan test` atau `npm test` — Pest 5 (semua test).
- `php artisan test --filter=LocalizationTest` — guard anti-hardcode copy UI; jalankan setiap
  menyentuh view/JS.
- `php artisan migrate` — migrasi DB. Development & test: SQLite; production: MySQL 8. Migrasi wajib
  portabel (tanpa `ENUM`, generated column, atau `SIGNAL` tanpa guard driver).
- `php artisan migrate:fresh --seed` — reset DB dev + seeder master data (khusus local/testing;
  produksi hanya role/permission).
- `php artisan db:seed` — seeder idempoten, aman dijalankan ulang. Password user contoh dari
  `SEED_USER_PASSWORD` (default lokal: `password`).
- `composer lint` — Pint (format PHP). `composer analyse` — Larastan level 6.
- `npm run build` / `npm run dev` — Vite (Tailwind v4 + Preline v5 + Alpine).
- `npm run seed:fake:generate` — Node membuat JSON data demo 24 bulan di `docs/fake-data/` (tanpa
  menyentuh DB).
- `npm run seed:fake` — generate + putar ulang JSON ke DB lewat `FakeDemoSeeder`. Wajib database
  bersih, local/testing saja.
- `php artisan forecast:train --all --sync` — latih ANN manual. Tanpa `--sync` masuk queue;
  `--facility` + `--drug` untuk satu pasangan; `--force` melatih ulang.
- `composer dev` — serve + queue + Pail + Vite sekaligus.

## Data Demo

- `scripts/seed-fake/` (Node) hanya menghasilkan `docs/fake-data/transactions.json`; tidak menyentuh
  DB dan tanpa dependency baru.
- `FakeDemoSeeder` memutar ulang event lewat service domain (PO, penerimaan, distribusi, BAST,
  pemakaian, opname, LPLPO, RKO) sehingga ledger, audit, dan SoD tetap konsisten. Batch demo
  berprefix `FAKE-`.
- Alur: `php artisan migrate:fresh --seed` → `npm run seed:fake` →
  `php artisan forecast:train --all --sync`.
- Window 24 bulan berakhir di bulan lalu (bulan berjalan belum utuh). Edge case: 1 lot kedaluwarsa
  (karantina + musnah), 1 near-ED, 1 BAST kurang kirim, 1 retur, 1 penerimaan draft, 1 penerimaan
  item rusak (masuk karantina), 1 opname.
- Hanya untuk local/testing; `FakeDemoSeeder` menolak berjalan di produksi dan menolak database yang
  sudah berisi transaksi.

## Kontrak API (v1)

- Prefix `/api/v1`, auth Bearer Sanctum, token kedaluwarsa 24 jam (`sanctum.expiration=1440`),
  throttle 60/menit (login 5/menit).
- Cookie sesi Blade → `/api/v1` hanya aktif untuk host di `SANCTUM_STATEFUL_DOMAINS`
  (`localhost:*` + `127.0.0.1:*` untuk dev; produksi domain riil tanpa wildcard). `APP_URL` harus
  sama dengan URL yang dipakai; bila host tidak terdaftar, Axios menerima 401 meski halaman sudah
  login.
- Sukses daftar: `{data, meta{current_page,per_page,total,last_page}}`. Sukses objek: `{data}`.
  Error: `{message, errors}` (422 validasi).
- Query daftar: `?page&per_page&sort&direction&q`; `per_page` maks 100, `sort` dibatasi whitelist
  per endpoint.
- Otorisasi lewat Policy + `FacilityQuery::apply()` untuk isolasi fasilitas; semua mutasi ditulis ke
  `audit_logs` (`MASTER`), auth ke `AUTH`.
- Gelombang 1 (selesai): `auth/login|logout|me`, `facilities`, `fund-sources`, `suppliers`, `drugs`,
  `drugs/{drug}/packagings`, `drug-prices`, `budgets`.
- Gelombang 2 (selesai): `purchase-orders` (+`/submit`, `/approve`, `/cancel`, `DELETE` draft),
  `receipts` (+`/verify`, `DELETE` draft). PO: validasi `VIA_IFK` vs `SELF_MANAGED` (BR-04),
  komitmen pagu saat approve, SoD pembuat≠penyetuju. Penerimaan: input draft (gudang) → posting oleh
  verifikator berbeda; posting menulis `stock_lots` + `stock_ledger` dalam satu transaksi ber-lock.
- Gelombang 3 (selesai): `stock-requests` (+`/submit`, `/approve`, `/reject`, `PUT`/`PATCH` draft,
  `DELETE` draft), `distributions`, `bast`. Permintaan hanya `VIA_IFK`; SBBK wajib tujuan anak
  langsung, FEFO default (override batch wajib alasan), stok keluar + `stock_in_transit` + ledger
  satu transaksi. BAST menulis `DISTRIBUTION_IN` sebesar qty SBBK lalu `SHORTAGE` sebesar selisih
  sehingga saldo akhir = qty diterima; selisih masuk `bast_discrepancies`.
- Gelombang 4 (selesai): `usages` (potong lot + ledger `USAGE`), `stock-opnames` (+`/submit`,
  `/approve`, `/reject`). Opname berjenjang: Pustu pending → disetujui PKM; `diff = fisik − sistem`
  diterapkan saat approve via ledger `OPNAME_ADJ`; pembuat ≠ penyetuju.

- Gelombang 5 (selesai): `lplpo-reports` (+`/submit`, `/approve`). Dibuat dari agregasi
  `stock_ledger` (stok awal, penerimaan, keluar) + `usages`; `SO = SK+SWK+SWT+SP`,
  `Permintaan = max(0, SO − Sisa)`; LPLPO PKM mengonsolidasi Pustu dan menyimpan `snapshot_json` per
  sub-unit; In-Transit belum BAST otomatis tidak terhitung.
- Gelombang 6 (selesai): `rkos` (+`/submit`, `/verify`, `/reject`, `/send`). Dihitung dari pemakaian
  12 bulan + saldo lot (`A=(B+C+D)−E`), semua fasilitas wajib lewat Dinas; verifikasi hanya Admin
  Dinas, pembuat ≠ verifikator, penolakan wajib alasan.
- Gelombang 7 (selesai): `quarantine-lots`, `returns` (+`/approve`, `/ship`, `/complete`),
  `destructions` (+`/approve`, `/execute`). Karantina memindahkan state lot (qty tetap, label unik);
  retur keluar via ledger `RETURN_OUT`; pemusnahan hanya dari QUARANTINE, keluar via `DESTRUCTION`
  saat BA dieksekusi, wajib 2 saksi + approve Admin.
- Gelombang 8 (selesai): `forecast-models` (+`/predict`), `forecast-runs`. ANN backprop `12-x-1` PHP
  murni (sigmoid, normalisasi `0,8·…+0,1`), snapshot dataset + SHA-256, training via queue
  `TrainDrugModel`, metrik MSE/RMSE/MAPE/SMAPE, backtest `TEST` + prediksi `LIVE`, histori <12 bulan
  ditolak 422.
- Gelombang 9 (selesai): job terjadwal `FlagNearEd` (01:00, ED lewat → karantina otomatis + label,
  near-ED → audit `stock.near_ed` tanpa ubah stok), `AgeInTransit` (01:15, `days_in_transit` +
  alert >7 hari), `TrainDrugModels` (02:00, dispatch training per fasilitas×obat dengan histori ≥12
  bulan). Semua idempoten, `withoutOverlapping` + `onOneServer`.
- Gelombang 10a (selesai): `dashboard/summary` adaptif per peran (stok, pagu, antrean approval,
  transit; cache 5 menit) + `stock-lots` (filter state/ED/cari, default hanya lot bersaldo) dan
  detail lot berisi 50 mutasi ledger. Halaman Blade `/stok`, `/stok/{lot}`, dan dashboard; ChartJS
  lazy hanya dimuat di non-Pustu.
- Gelombang 10b (selesai): halaman master data `/obat`, `/supplier`, `/sumber-dana` (+pagu),
  `/fasilitas`; `form-async` mendukung ubah via `openFor` (method PUT, trigger opsional), endpoint
  `facilities` memuat relasi induk.
- Gelombang 10c (selesai): halaman Purchase Order — daftar, form buat/ubah multi-item (`po-form`:
  kemasan per obat, total & sisa pagu real-time, validasi kanal VIA_IFK/SELF_MANAGED), detail dengan
  ajukan/setujui/batalkan (`po-detail`, SoD pembuat≠penyetuju), palette Ctrl/Cmd+K.
- Refactor 10c: header PO memakai `x-inputs.select/text/textarea`; baris item memakai komponen
  reusable `line-items` (select & input number Preline, input rupiah, opsi async, kolom computed +
  total) yang juga dipakai di galeri komponen.
- Gelombang 10d (selesai): halaman penerimaan `/penerimaan`, `/penerimaan/buat`,
  `/penerimaan/{receipt}` — daftar `data-table` server, form prefill dari PO (`receipt-form`),
  detail dengan verifikasi/posting ber-konfirmasi (`receipt-detail`, SoD pembuat≠verifikator).
  Backend: penerimaan melebihi sisa PO ditolak 422 (validasi request + guard row lock di
  `ReceiptPoster`), `po_item_id` wajib milik PO yang sama, item `condition=damaged` diposting ke lot
  `QUARANTINE` + label `QRN` (BR-08). `line-items` menambah tipe kolom `month` (ED `YYYY-MM`) dan
  properti `sync` (faktor kemasan `qty_in_base` → qty base computed).
- Gelombang 10f (selesai): halaman permintaan (`/permintaan`, buat/ubah, detail with
  ajukan/setujui/tolak/hapus), SBBK (`/distribusi`, buat, in-transit, detail), dan BAST (`/bast`,
  buat, detail). `line-items` mendapat kolom `lot` (FEFO otomatis + override batch wajib alasan,
  `setContext` fasilitas/sumber dana, `showWhen`), navigasi distribusi aktif, scoping permintaan
  menyertakan `parent_facility_id`, `kepala_gudang` dapat menyetujui permintaan masuk, approve
  mengisi `qty_approved_base`, daftar SBBK membawa `in_transit_days`, dan policy BAST berlaku untuk
  pengirim & penerima. Lampiran BAST bertanda tangan disimpan privat lewat `AttachmentStore`
  (`storage/app/private`), diunggah multipart, dan diunduh lewat
  `GET /api/v1/bast/{bast}/signed-file`.
- Gelombang 10g (selesai): halaman pemakaian (`/pemakaian`, batch `POST /api/v1/usages/batch`
  atomik) dan opname (`/opname`, form baris dinamis, detail readonly, foto bukti). Draft opname bisa
  diubah/dihapus pembuat (`PUT`/`DELETE`, snapshot sistem dihitung ulang); opname final dikoreksi
  lewat opname baru. Pemakaian immutable: koreksi lewat `POST /api/v1/usages/{usage}/void` (alasan
  wajib, permission `usage.void`, ledger `USAGE_VOID`, saldo kembali ke lot asal) dan pemakaian void
  dikecualikan dari LPLPO/RKO/forecast. IFK hanya boleh mencatat pemakaian rusak/ED/susut, daftar
  pemakaian dibatasi `R (Own)`, dan `line-items` mendapat kolom `photo` serta `computed difference`.
- Gelombang 10h (selesai): halaman LPLPO (`/lplpo`, sheet + sub-unit, approval pemberian, triwulan),
  RKO (`/rko`, mode otomatis/manual, verifikasi/tolak/kirim, `rkos.created_by`), dan prediksi ANN
  (`/prediksi`, training queue + polling, metrik/log/run, prediksi). LPLPO triwulan menjumlah 3
  bulan, `lplpo-sheet` mendapat kolom pemberian, RKO menolak obat duplikat, dan `forecast.read`
  diberikan ke `operator_pustu`.
- Global search (selesai): `GET /api/v1/search?q=&type=` agregat 19 grup
  (obat, fasilitas, supplier, sumber dana, lot stok, PO, penerimaan,
  permintaan, SBBK, BAST, pemakaian, opname, LPLPO, RKO, forecast,
  karantina, retur, pengguna, audit) untuk palette `Ctrl/Cmd+K`; `q` min 2
  karakter, maks 5 item per grup, grup hanya bila `viewAny` + isolasi
  `FacilityQuery::apply()` (SBBK/BAST/permintaan scope pengirim–penerima),
  tiap item hanya `id,label,subtitle,url` (navigasi ke halaman detail).
- Gelombang 10i (selesai): halaman pengguna (`/pengguna`, API `users` + `form-async`, peran,
  fasilitas, status, risiko, whitelist; soft delete selain akun sendiri) dan audit trail (`/audit`,
  `audit-logs` read-only dengan isolasi fasilitas + detail payload). Audit pengguna dicatat sebagai
  `user.created`, `user.updated`, dan `user.deleted`; `data-table` mendukung `default-direction`.
- Ekspor PDF (kop + QR + tanda tangan) dan XLSX untuk PO, SBBK, BAST, LPLPO, RKO, BA Opname melalui
  `DocumentExportData` + `DocumentExportController` (Policy sama dengan detail).
- Belum: uji beban konkurensi stok (MySQL, prosedur di `docs/nfr-verification.md`) dan
  Lighthouse/TTI manual pada emulasi 3G.

## Konvensi Bahasa

- Dokumen & UI: Bahasa Indonesia.
- Nama tabel, nama kolom, dan nilai enum di database: Bahasa Inggris.
- Semua copy UI wajib lewat `__('...')` dari `lang/id/`: teks, placeholder, `aria-label`, judul
  halaman (`@section('title')`), toast, empty state, dan pesan validasi. Dilarang hardcode teks
  Indonesia di Blade, komponen, maupun JS.
- Label enum hanya lewat `lang/id/enums.php` + helper `enum_label()`; nilai enum di database tetap
  Bahasa Inggris.
- String untuk komponen JS lewat `lang/id/js.php` + `resources/js/components/i18n.js` (`trans()`),
  disuntik dari blok `#js-labels` di layout. Jangan menyimpan copy di file `.js`.
- Tidak diterjemahkan: nama produk "Ruang Obat", akronim domain (LPLPO, RKO, BAST, SBBK, FEFO, PO,
  KFA, ED), dan data dari database.
- Key per modul: `common`, `nav`, `components`, `master`, `stock`, `procurement`, `auth`,
  `dashboard`, `js`, `validation`, `enums`, `dev`. Nilai teks dipertahankan persis saat refactor
  agar test UI tidak berubah.
- Guard wajib hijau: `php artisan test --filter=LocalizationTest`. Test menolak key yang tidak ada
  dan teks Indonesia di text node/atribut umum Blade.
- Pesan error API/service di `app/` belum tercakup guard; bila menyentuhnya, pindahkan ke lang dan
  perluas guard pada pass terpisah.

## Stack (mengikat — jangan diganti tanpa persetujuan)

- Backend: Laravel 13, REST API `/api/v1`, Sanctum, Fortify, Socialite, Spatie Permission.
- Frontend: Blade + Tailwind CSS v4 + Preline v5 + AlpineJS + AxiosJS.
- Dilarang: HTMX, DataTable/jQuery, Tom Select, Flatpickr langsung.
    - Select → Preline Advanced Select (`hasSearch: false` bila opsi < 10).
    - Date → Preline Advanced Datepicker (Vanilla Calendar Pro + lodash).
- ChartJS hanya di dashboard, lazy-load. Halaman operasional Pustu tanpa ChartJS.
- Tabel: komponen custom `data-table` 2 mode — `server` (> 100 baris) dan `simple` (< 50 baris),
  dengan skeleton 5–8 baris, tanpa reload halaman.
- Animasi/transisi wajib menghormati `prefers-reduced-motion`.

## Aturan Data (tidak boleh dilanggar)

- `stock_ledger` append-only: tidak ada `UPDATE`/`DELETE`; koreksi hanya via void dokumen, opname,
  BA selisih, retur, atau pemusnahan.
- `DELETE` hanya untuk draft milik pembuat (`created_by`) pada PO, penerimaan, permintaan, dan
  opname; dokumen non-draft memakai cancel/void + BA. PO yang sudah punya penerimaan tidak bisa
  dihapus.
- Kunci stok: `(facility_id, drug_id, batch_no, expired_date, fund_source_id, state)`.
- Kuantitas dalam base unit `DECIMAL(18,4)`; uang `DECIMAL(18,2)`; tidak boleh float.
- Segregation of Duties: pembuat PO/opname/LPLPO ≠ penyetuju; Admin tidak menginput penerimaan
  fisik.
- `users` = tabel bawaan Laravel + migrasi tambahan; jangan mengedit migrasi bawaan Laravel.
- Prediksi wajib menyimpan snapshot dataset + log epoch; ANN ditolak bila histori < 12 bulan.
- Semua mutasi stok dalam satu DB transaction dengan row lock; saldo tidak boleh negatif.

## Aturan Bisnis Kunci

- Sumber dana: `VIA_IFK` vs `SELF_MANAGED`. RKO wajib lewat Dinas untuk semua tipe sumber dana.
- Rumah Sakit punya dua jalur: mandiri (PO sendiri via e-Katalog) dan program (permintaan ke IFK).
  Jangan perlakukan RS seperti Puskesmas.
- Pustu hanya mengirim LPLPO sub-unit dan draf angka; tidak menyusun RKO sendiri.
- LPLPO: `Persediaan = Stok Awal + Penerimaan`, `Sisa = Persediaan - Pemakaian`,
  `SO = SK + SWK + SWT + SP`, `Permintaan = max(0, SO - Sisa)`.
- FEFO sebagai default; override batch wajib alasan + persetujuan Kepala Gudang + log.
- Distribusi memakai SBBK + BAST; selisih dicatat sebagai mutasi `SHORTAGE`, bukan dihapus.
- ED `YYYY-MM` berarti berlaku sampai hari terakhir bulan tersebut.

## Anti Scope-Creep

Jangan menambahkan tanpa persetujuan eksplisit:

- modul rapat/notulen (rakor tetap di luar sistem);
- depo internal (UGD, rawat jalan, KIA) sebagai entitas stok terpisah — pemakaian dicatat agregat;
- SIMRS/RME pasien, diagnosis, atau resep individual;
- integrasi e-Monev, e-Katalog, SIPNAP (Fase 2);
- package ML baru untuk v1 (ANN ditulis PHP murni).

## Alur Kerja

1. Baca `ROADMAP.md` sebelum mulai bekerja.
2. Selesaikan satu modul sampai test hijau sebelum pindah ke modul lain.
3. Perbarui `ROADMAP.md` (centang) hanya setelah pekerjaan benar-benar terverifikasi.
4. Perubahan skema DB wajib memperbarui `Database-Schema.md`; perubahan stack wajib memperbarui
   `Tech-Stack.md`; perubahan kebutuhan wajib memperbarui `PRD.md`.
5. Perubahan copy UI: tambahkan key di `lang/id/<modul>.php`, panggil `__()`, lalu jalankan
   `php artisan test --filter=LocalizationTest`.
6. Jalankan `npm run markdown:check` sebelum menyatakan pekerjaan selesai.

## Konvensi Markdown

- Prettier merapikan prose (`proseWrap: "always"`, `printWidth: 100`) tetapi **tidak membungkus isi
  sel tabel** — lebar tabel ditentukan isi, bukan `printWidth`.
- Baris tabel maks 100 kolom. Bila penjelasan tidak muat, tulis sebagai prose/bullet di bawah tabel
  (atau ubah tabel menjadi daftar per item), jangan biarkan satu sel melebar.
- Pengecualian: tabel matriks RBAC di `PRD.md` §4 dan tabel kolom di `Database-Schema.md` boleh
  lebih lebar karena setiap kolomnya bermakna; jaga agar tidak melebihi ~150 kolom.
- `printWidth` tidak berlaku untuk isi sel, jadi membungkus sel dengan `<br>` hanya bila benar-benar
  perlu.

===

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
