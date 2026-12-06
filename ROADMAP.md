# Roadmap — Ruang Obat (Spesifikasi & Implementasi)

Papan status pekerjaan Ruang Obat. Proyek `dinkes` lama diarsipkan di
`C:\Users\Admin\.opencode\plan\plan-dinkes-arsip.md`.

- Terakhir diperbarui: 2026-12-03
- Workspace: `D:\project-II\ruang-obat`
- Dokumen acuan: `PRD.md` (v1.6), `Tech-Stack.md` (v1.4), `Database-Schema.md` (v1.5)
- Fase saat ini: **spesifikasi selesai, scaffold Laravel 13 terpasang, implementasi modul dimulai**

Keterangan:

| Simbol | Arti                                     |
| :----: | :--------------------------------------- |
|   ✅   | Selesai dan sudah diverifikasi           |
|   🟡   | Sebagian / perlu verifikasi pihak ketiga |
|   ⬜   | Belum dimulai                            |

---

## 1. Audit & Revisi PRD

- [x] Audit awal `PRD.md` v1.0 terhadap referensi (Permenkes 72/74/26/2020/5/2019, Juknis RKO,
      Juknis Yankefar 2019, KMK ILP, Depkes 2002, SOP SBBK)
- [x] Perbaiki dasar hukum (74/2016 jo. 26/2020 + 72/2016 + 5/2019 + Juknis RKO)
- [x] Pecah peran RS: IFRS mandiri e-Katalog vs jalur program IFK (hapus asumsi RS = Puskesmas)
- [x] Perbaiki rumus LPLPO & Stok Optimum ke standar Depkes (`SO = SK+SWK+SWT+SP`,
      `Permintaan = SO-SS`)
- [x] Tegaskan Pustu tidak menyusun RKO mandiri; penanggung jawab Tim Perencanaan + Apoteker PJ
- [x] Tambah definisi ringan `Induk = agregat Gudang Farmasi` vs `Sub-Unit = eksternal` (anti depo
      internal)
- [x] Revisi RBAC + SoD (pembuat ≠ penyetuju PO/opname/LPLPO), 2FA berbasis risiko peran
- [x] Prosedur SBBK + BAST + selisih (`susut-kirim`) agar ledger tetap balance
- [x] Alur retur PBF (TTRB/RMA) + pemusnahan (BA + saksi) masuk scope
- [x] NFR dibuat terukur (TLS 1.2+, idle 15 mnt, Pustu <500KB, uji 50 konkurensi)
- [x] Pembedaan `VIA_IFK` vs `SELF_MANAGED` per sumber dana untuk RS-BLUD & PKM-BLUD
- [x] Seragamkan nilai enum teknis ke Inggris + label Indonesia di lapisan tampilan
- [x] Sinkronkan status PO (`draft → submitted → approved → partial → closed/cancelled`) & status
      RKO
- [x] Format Prettier (`markdown:format` + `markdown:check` lolos)

## 2. Tech Stack

- [x] Tentukan backend Laravel 13 + REST API `/api/v1`
- [x] Tentukan frontend Blade + Tailwind v4 + Preline v5 + Alpine + Axios
- [x] Coret HTMX (hindari dua pola request)
- [x] Coret DataTable/jQuery → komponen tabel custom Alpine + Axios 2 mode (`server`/`simple`)
- [x] Tentukan skeleton loading pada `data-table` (5–8 baris, `aria-busy`, tanpa layout shift)
- [x] Coret Tom Select → Preline **Advanced Select** (`hasSearch:false` bila opsi <10, remote +
      infinite scroll)
- [x] Coret Flatpickr langsung → Preline **Advanced Datepicker** (Vanilla Calendar Pro + lodash)
- [x] Konfirmasi Preline v5 resmi Tailwind v4 (`@import`, `@source`, `@plugin`)
- [x] Tentukan ANN Backprop Laravel murni `12-12-1` (fallback `12-13-1`), tanpa package ML di v1
- [x] Katalog 16 reusable components + struktur repo
- [x] Selaraskan auth: Fortify (2FA di tabel `users`) + Socialite + Sanctum
- [x] Format Prettier lolos

## 3. Database Schema

- [x] Konvensi: InnoDB, `DECIMAL` untuk uang/kuantitas, append-only ledger, `facility_id` wajib
- [x] Master: facilities, users, fund_sources, budgets, suppliers, drugs (KFA 91/92/93/94),
      packagings, prices
- [x] Pengadaan: purchase_orders(+`submitted`, SP/DPA, SoD), items, receipts, receipt_items
- [x] Stok: stock_lots (kunci komposit), stock_ledger immutable, in_transit, opname + lines
- [x] Distribusi: stock_requests, distributions (SBBK), bast, bast_discrepancies
- [x] Pemakaian & LPLPO: usages, lplpo_reports/lines (generated), lplpo_sub_units
- [x] Perencanaan: rkos/rko_lines, pustu_draft_needs
- [x] Prediksi: `forecast_datasets` (snapshot + hash), `forecast_models`, `forecast_train_logs`,
      `forecast_runs`
- [x] Karantina, retur, pemusnahan
- [x] Audit: audit_logs, document_sequences
- [x] Pakai tabel `users` bawaan Laravel + migrasi tambahan (bukan susun ulang), Fortify JSON 2FA
- [x] Seragamkan enum ke Inggris + §2.1 Display Label Mapping (`lang/id/enums.php`)
- [x] Aturan integritas DB 1–11 (immutable trigger, non-negatif, SoD, unique nomor, ANN <12 bln
      ditolak)
- [x] Format Prettier lolos

## 3a. Gap Implementasi Skema v1.5

`Database-Schema.md` sudah dipromosikan ke **v1.5** (2026-12-03), tetapi kode & migrasi masih setara
**v1.4**. Bagian ini memetakan gap tersebut sebagai backlog implementasi. Status: **Absen** = belum
ada sama sekali, **Parsial** = sebagian, **Sesuai** = sudah benar.

| #   | Item v1.5                                                           | Status                 |
| :-- | :------------------------------------------------------------------ | :--------------------- |
| 1   | Tabel `facility_drug_settings` (min/max/near_ed per fasilitas)      | ✅ Selesai             |
| 2   | Hapus `drugs.min_stock_base` (pindah ke per-fasilitas)              | ✅ Selesai             |
| 3   | Tabel `facility_user_roles`, hapus `model_has_roles.facility_scope` | **Absen (berlawanan)** |
| 4   | `stock_in_transit.status` jadi proyeksi, bukan kolom input manual   | **Parsial**            |
| 5   | `rkos.version` + unique `(facility_id, year, version)`              | **Absen**              |
| 6   | `purchase_orders` status `rejected` + `rejection_note`              | ✅ Selesai             |
| 7   | `receipts` void (`voided_at/by`, `void_reason`, status `voided`)    | ✅ Selesai             |
| 8   | `returns` dipecah header + `return_items` (multi-lot)               | **Absen**              |
| 9   | `label_code`/`ttrb_no`/`ba_number` unique per fasilitas             | **Parsial**            |
| 10  | `stock_ledger.balance_after_base` nullable (NULL untuk in-transit)  | ✅ Selesai             |
| 11  | `drug_prices` unique + CHECK + aturan anti-overlap                  | ✅ Selesai             |
| 12  | `stock_opnames` unique `(facility_id, period)`                      | ✅ Selesai             |
| 13  | Nomor dokumen unique per fasilitas+tipe+tahun                       | **Parsial**            |
| 14  | `usages.void_ledger_id` FK → `stock_ledger`                         | ✅ Selesai             |
| 15  | Service tunggal `BudgetService` & `DistributionService`             | ✅ Selesai (Budget)    |
| 16  | Tidak ada generated column                                          | **Sesuai** ✅          |
| 17  | `bast` & `distributions` punya `facility_id` + `created_by`         | ✅ Selesai             |
| 18  | Butir integritas 13–18 (ledger in/out eksklusif, chaining, dll.)    | **Parsial**            |

Detail bukti per-item ada di riwayat inventarisasi; catatan penting:

- Item 3 bergerak **arah berlawanan**: `2026_11_30_153100` justru menambah kolom
  `model_has_roles.facility_scope`, dipakai `FacilityAccess` dan `UserSeeder`.
- Item 2 memerlukan rewrite read-path: `DashboardSummary`, `StockLotController`, dua Blade
  (`master/drugs`, `stock/drug`), `DrugSeeder`, `DrugRequest`, serta dua assertion test.
- Tabel `passkeys` (dari `laravel/passkeys`) ada di migrasi tetapi belum terdokumentasi di skema
  mana pun — perlu ditambahkan saat implementasi v1.5.
- CHECK & trigger immutable hanya aktif di MySQL; dev/test SQLite menegakkan lewat lapisan aplikasi.
  Gerbang rilis tetap uji MySQL di `docs/nfr-verification.md`.

Implementasi gap ini dikerjakan per-kelompok mengikuti urutan migrasi §14 v1.5 dan wajib lulus test
integritas di SQLite **dan** MySQL.

---

## 4. Perlu Verifikasi Pihak Ketiga

- [ ] Review `PRD.md` oleh Apoteker Penanggung Jawab / Dinas Kesehatan
- [ ] Konfirmasi format LPLPO & SBBK dengan format daerah yang berlaku
- [ ] Konfirmasi daftar sumber dana & pagu riil (APBD-I, APBD-II, DAK, BOK, BLUD, JKN)
- [ ] Konfirmasi kebijakan retur per PBF (3–6 bulan pre-ED, box utuh)
- [ ] Konfirmasi kebutuhan lisensi Preline (versi Pro/Blocks atau cukup open-source)
- [ ] Naikkan status PRD dari _Draft Revisi_ ke _Final Baseline_ setelah verifikasi

## 5. Backlog Implementasi (belum dimulai)

- [x] Scaffold Laravel 13 + Vite + Tailwind v4 + Preline v5
- [x] Migrasi: master, ledger, distribusi, LPLPO, RKO, forecast
- [x] Seeder: fasilitas, fund source, KFA sample, role/permission
- [x] Policy + query scope RBAC (`Own`, `Own+Child`, `IFK`, `All`)
- [x] Service domain: `PurchaseOrderService`, `ReceiptPoster`, `DistributionIssuer`, `BastReceiver`,
      `UsageRecorder`, `OpnameService`, `LplpoGenerator`, `RkoGenerator`, `ForecastDatasetBuilder`,
      `ForecastTrainer`, `AnnNetwork`
- [x] Job: `TrainDrugModels`, `FlagNearEd`, `AgeInTransit`
- [x] API `/api/v1` + komponen Blade (§3.5 Tech-Stack)
- [x] Halaman login Blade: form AJAX Axios ke Fortify, validasi server, throttle, audit login,
      tombol Google placeholder
- [x] Komponen Blade Batch 1: layout dinamis (sidebar ≥1600px, topbar <1600px), input
      (text/email/password/textarea/checkbox/select/date), button, feedback, badge ED/stok,
      pagu-meter, doc-header, confirm-approve, `enum_label()`, galeri `/dev/components`
- [x] Komponen Blade Batch 2: `data-table` server/simple (sort/search/filter/pagination, skeleton
      5–8/3 baris, empty/error+retry, renderer kolom, event aksi), `form-async` (modal Preline, 422
      per field, anti double-submit, toast + `form-success`), toast host global
- [x] Komponen Blade Batch 3: `stock-picker-fefo` (default FEFO + override alasan), `lplpo-sheet`
      (gudang + sub-unit), `receive-check` (penuh/parsial + selisih), `opname-form`
      (sistem/fisik/selisih + alasan wajib), `forecast-card` (MAPE/SMAPE/RMSE, sparkline, prediksi,
      blok histori <12 bulan)
- [x] Input lanjutan: file upload default, input-style file picker, single-image/avatar, input
      number compact, combobox, PIN input, radio group, switch, strong password; Dropzone + Preline
      plugin + galeri
- [x] Halaman Dashboard informatif renovasi: baris KPI bergaya tautan, panel peringatan gabungan,
      grafik tren mutasi & pemakaian 6 bulan (`usageTrendChart`), sebaran ED untuk semua peran, feed
      aktivitas terbaru (`audit_logs`), dan kartu kesehatan operasional (varians opname, fill-rate
      LPLPO, MAPE forecast) — semua gated izin & di-cache 5 menit
- [x] Widget sebaran ED server-rendered (bar proporsional per bucket, tanpa ChartJS) dengan tautan
      `?ed=…` yang langsung mengisi filter tabel stok (`data-table` menerima `default` filter)
- [x] Stok/Batch (`/stok`, `/stok/{lot}`), ChartJS lazy
- [x] Halaman master data: `/obat`, `/supplier`, `/sumber-dana` (+pagu), `/fasilitas`; `form-async`
      mendukung mode ubah (`openFor` + method PUT, trigger opsional)
- [x] Halaman Purchase Order: daftar, form buat/ubah multi-item (pagu real-time, kemasan), detail
      dengan ajukan/setujui/batalkan + SoD, palette Ctrl/Cmd+K
- [x] Halaman Penerimaan: daftar, form prefill PO (`month` ED + faktor kemasan), detail +
      verifikasi/posting ber-konfirmasi; guard sisa PO & item rusak → karantina
- [x] Hapus draft (pembuat saja): PO, penerimaan, permintaan — API + policy + tombol konfirmasi di
      detail PO/penerimaan
- [x] Hapus master data (admin dinas) via komponen reusable `confirm-dialog`; record yang sudah
      dipakai transaksi ditolak 422 dan diarahkan nonaktif lewat Ubah
- [x] Komponen `line-items` (editor baris dinamis reusable) + header PO memakai `x-inputs.*`;
      tercatat di katalog Tech-Stack
- [x] Halaman Permintaan: daftar, form draft (sumber dana VIA_IFK, induk otomatis), detail dengan
      ajukan/setujui/tolak/hapus draft; penyetuju IFK (`kepala_gudang`) + scoping daftar incoming;
      `qty_approved_base` terisi saat approve
- [x] Halaman SBBK + In-Transit: daftar & aging, form penerbitan (prefill permintaan, kolom batch
      `lot` FEFO/override + alasan), detail + aksi terima
- [x] Halaman BAST: daftar, pilih SBBK in-transit, form `receive-check` (penuh/parsial + selisih),
      detail + unduh lampiran
- [x] Modul penyimpanan lampiran privat (`AttachmentStore`) + endpoint unduh BAST bertanda tangan
- [x] Halaman Pemakaian: daftar + detail, form batch atomik (`POST /api/v1/usages/batch`), void
      pemakaian ber-alasan (ledger `USAGE_VOID`, saldo kembali ke lot asal), IFK hanya
      rusak/ED/susut, scoping `R (Own)`, dan eksklusi void dari LPLPO/RKO/forecast
- [x] Halaman Opname: daftar/form dinamis/detail, foto bukti via `AttachmentStore`, draft Ubah/Hapus
      oleh pembuat (snapshot sistem dihitung ulang), ajukan/setujui/tolak dengan SoD
- [x] Halaman LPLPO: daftar/form (bulanan & triwulan)/detail sheet + sub-unit, ajukan, setujui
      dengan jumlah pemberian per obat
- [x] Halaman RKO: daftar/form mode otomatis & manual, ajukan/verifikasi/tolak/kirim,
      `rkos.created_by` untuk SoD
- [x] Halaman Prediksi ANN: daftar model, form training (parameter lanjutan), detail kartu metrik +
      log epoch + prediksi, polling status training
- [x] Halaman Pengguna (`/pengguna`): daftar, tambah/ubah via `form-async` (peran, fasilitas,
      status, risiko, whitelist), hapus (soft delete, bukan akun sendiri)
- [x] Halaman Peran & Izin (`/peran`, khusus Admin Dinas): tambah/ubah role dalam satu modal berisi
      nama + matriks permission (pencarian, filter dipilih, deskripsi permission), simpan gabungan
      nama & permission, nama role bawaan dikunci, `admin_dinas` dikunci penuh, `role.*` hanya Admin
      Dinas
- [x] Halaman Audit Trail (`/audit`, `/audit/{log}`): daftar read-only dengan isolasi fasilitas,
      filter grup/aksi, detail payload sebelum/sesudah
- [x] Halaman Profil (`/profil`) & Pengaturan (`/pengaturan`): avatar (disk privat via
      `AttachmentStore`), nama/email/telepon/jabatan + audit, ubah kata sandi (Fortify), 2FA
      (aktivasi QR + konfirmasi + recovery, gated `password.confirm`), daftar & keluarkan sesi
      token, preferensi notifikasi & tampilan di `users.preferences` (lebar konten `maxwidth`
      1280px/`fullwidth` 1600px, tampilan menu `sidebar`/`topbar` horizontal di bawah header);
      dropdown header aktif
- [x] Ekspor PDF (kop + QR + tanda tangan) dan XLSX untuk PO, SBBK, BAST, LPLPO, RKO, dan BA Opname
- [x] Impor/ekspor supplier (XLSX/XLS/CSV): ekspor mengikuti filter `q`/`is_active`, impor parsial
      per baris dengan kunci nama PBF + laporan error bernomor baris, template 2 sheet
- [x] Impor/ekspor obat (XLSX/XLS/CSV) di halaman `/obat`: ekspor mengikuti filter
      `q`/`category`/`is_active`, impor parsial per baris dengan kunci nama generik + kekuatan +
      bentuk sediaan + laporan error bernomor baris, template 2 sheet
- [x] Test: SoD (PO, penerimaan, permintaan, opname, LPLPO, RKO), immutable ledger (model guard +
      trigger MySQL), dan akurasi ANN (MAPE/SMAPE + backtest TEST)
- [x] Uji NFR Pustu otomatis: payload <500 KB dan respons server <5 dtk pada
      dashboard/stok/pemakaian
- [ ] Uji beban konkurensi stok (dua issuer paralel di MySQL) — prosedur di
      `docs/nfr-verification.md`
- [ ] Lighthouse ≥80 & TTI <5 dtk pada emulasi 3G — prosedur manual di `docs/nfr-verification.md`

## 6. Keputusan Arsitektur (mengikat)

| Topik         | Keputusan                                                                 |
| :------------ | :------------------------------------------------------------------------ |
| Sumber dana   | `VIA_IFK` vs `SELF_MANAGED`; RKO wajib via Dinas untuk semua tipe         |
| RS            | Jalur mandiri (PO sendiri) + jalur program (IFK); bukan replika Puskesmas |
| Pustu         | Hanya LPLPO sub-unit + draf angka; tidak kirim RKO, tanpa modul rakor     |
| Depo internal | Tidak dimodelkan; pemakaian UGD/rawat jalan = agregat                     |
| Ledger        | Append-only, koreksi via void/opname/BA, bukan edit                       |
| Prediksi      | ANN Backprop PHP murni, wajib snapshot dataset + log epoch                |
| Frontend      | Laravel Blade + Alpine + Axios; tanpa HTMX/DataTable/TomSelect/Flatpickr  |
| Enum          | Inggris di DB, Indonesia hanya label tampilan                             |

## 7. Riwayat Pembaruan

Catatan kronologis per area. Detail teknis lengkap ada di §1–§6; bagian ini sengaja ringkas agar
mudah dipindai.

### Skema v1.5

- **2026-12-03** — Gelombang 1 selesai: `facility_drug_settings` (min/max/near-ED per fasilitas)
  menggantikan `drugs.min_stock_base`; `stock_ledger.balance_after_base` nullable + index `+id`;
  `drug_prices` unique/anti-overlap; `stock_opnames` unique `(facility_id, period)`;
  `usages.void_ledger_id`; `distributions`/`bast` dapat `facility_id` + `created_by`. Test
  `SchemaV15WaveOneTest`.
- **2026-12-03** — Gelombang 2 selesai: PO `rejected` + `rejection_note` (lepas komitmen pagu);
  penerimaan dapat void (ledger `RECEIPT_VOID`, saldo & `actual` dikembalikan, `received_base`
  dikembalikan); `BudgetService` menjadi satu-satunya penulis `committed`/`actual` (tahun mengikuti
  `received_at`); `receipts.receipt_number` unique per fasilitas. Test `SchemaV15WaveTwoTest`.
- **2026-12-03** — `Database-Schema.md` dipromosikan ke v1.5 (dari draft `Database-Schema-V1-5.md`);
  v1.4 diarsipkan sebagai riwayat dokumen. Gap implementasi kode terhadap v1.5 didaftar di §3a.

### Housekeeping

- **2026-12-02** — Sinkronkan tanggal header dengan entri terakhir; pindahkan dokumen referensi
  `LPLPO-1.pdf` → `docs/references/lplpo-contoh.pdf` dan `RKO-1.pdf` →
  `docs/references/rko-contoh.pdf`; tambahkan `/.commandcode/` ke `.gitignore` (config lokal agen).

### Spesifikasi & arsip

- **2026-11-30** — Dipindahkan ke root proyek sebagai `ROADMAP.md`.
- **2026-11-30** — Dokumen dibuat; seluruh pekerjaan spesifikasi PRD, Tech-Stack, dan
  Database-Schema dicatat selesai.
- **2026-11-29** — `plan.md` lama (proyek dinkes) diarsipkan ke `plan-dinkes-arsip.md`.

### Fondasi: scaffold, skema, seeder, job

- **2026-11-30** — Scaffold Laravel 13.44.1 di root proyek: Vite 7 + Tailwind 4.3 + Preline 5.1
  (impor per-plugin, JS 114 kB), Pest 5.3.7 + Larastan level 6 + Pint, composer/npm lock, OPcache
  PHP 8.4.12 aktif.
- **2026-11-30** — 33 migrasi skema (39 tabel domain) lolos `migrate:fresh`, `migrate:reset`, dan
  `migrate` ulang di SQLite; CHECK + trigger immutable MySQL via migrasi terpisah; `password` tetap
  NOT NULL.
- **2026-11-30** — Seeder master data: 8 fasilitas (Dinkes→RS/2 PKM→4 Pustu), 7 sumber dana, 42 obat
  Fornas FPKTP + 74 kemasan, 2 PBF, 9 pagu, 72 counter dokumen, 8 role / 83 permission, 11 user
  contoh; idempoten + 3 test regresi.
- **2026-11-30** — 39 model Eloquent (relasi + cast desimal/tanggal/JSON, `$guarded=['id']`) +
  `User` dengan `HasRoles`, `SoftDeletes`, cast `encrypted` 2FA, helper `requiresTwoFactor()`; test
  pemetaan tabel & relasi.
- **2026-11-30** — Job terjadwal: `FlagNearEd` (auto-karantina ED lewat + flag near-ED),
  `AgeInTransit` (aging + alert >7 hari), `TrainDrugModels` (batch malam); jadwal di
  `routes/console.php`, idempoten + `withoutOverlapping`/`onOneServer`; 4 test.

### API v1 & RBAC

- **2026-12-06** — Impor/ekspor obat: `GET /obat/export` (XLSX 18 kolom full round-trip, hormati
  filter `q`/`category`/`is_active`) + `GET /obat/template` (sheet data + petunjuk) di web, dan
  `POST /api/v1/drugs/import` (XLSX/XLS/CSV, maks. 5 MB/1.000 baris, upsert per kunci nama generik +
  kekuatan + bentuk sediaan, validasi parsial + error per baris, tolak obat soft-deleted/duplikat
  dalam berkas); modal `drug-import`, audit `drug.imported`/`exported`/`template_downloaded`; 9
  test.

- **2026-12-03** — Impor/ekspor supplier: `GET /supplier/export` (XLSX 7 kolom, hormati filter
  `q`/`is_active`, nomor izin sebagai teks) + `GET /supplier/template` (sheet data + petunjuk) di
  web, dan `POST /api/v1/suppliers/import` (XLSX/XLS/CSV, maks. 5 MB/1.000 baris, upsert per nama
  case-insensitive, validasi parsial + error per baris, tolak nama soft-deleted/duplikat dalam
  berkas); modal `supplier-import`, audit `supplier.imported`/`exported`/`template_downloaded`; 9
  test.

- **2026-12-01** — Lengkapi permintaan: `PUT/PATCH /api/v1/stock-requests/{id}` (draft milik
  pembuat, item diganti seluruhnya, validasi induk langsung + `VIA_IFK`, audit
  `stock_request.updated`); policy `update` diperketat ke `created_by`. Tambah user demo
  `apoteker.rs` (role `apoteker_pj`, RS-01) sehingga jalur program RS → IFK bisa diuji; test RS:
  buat/ubah/hapus draft berhasil, approve tetap 403 (milik Dinas). Seeder kini 11 user contoh.

- **2026-12-01** — Legenda `D` PRD diperjelas menjadi _hapus draft milik pembuat_; `DELETE`
  diaktifkan untuk `purchase-orders`, `receipts`, dan `stock-requests` (hanya status `draft`, policy
  `created_by` = user, audit `*.deleted`), PO yang sudah punya penerimaan ditolak 422. Permission
  `receipt.delete` ditambahkan; role `pembuat_po`, `petugas_gudang`, `kepala_gudang`, `apoteker_pj`,
  `operator_pkm`, `operator_pustu` mendapat `delete` sesuai lingkupnya. Tombol hapus draft tersedia
  di detail PO dan penerimaan; 7 test API/policy + 4 assertion halaman baru.

- **2026-12-01** — Selaraskan izin penerimaan dengan matriks PRD §4.B: `penyetuju_po` mendapat
  `receipt:verify` (verifikator penerimaan RS mandiri), `apoteker_pj` mendapat
  `receipt:create`/`receipt:update` (input penerimaan PKM). SoD pembuat ≠ verifikator tetap berlaku;
  test RBAC penerimaan lintas fasilitas (RS/PKM) ditambahkan.

- **2026-11-30** — Perbaikan 401 data-table: `SANCTUM_STATEFUL_DOMAINS` dev menambahkan wildcard
  port (`localhost:*`, `127.0.0.1:*`) sehingga cookie sesi tetap dipakai Axios di port mana pun;
  `APP_URL` tetap jadi host stateful otomatis. Test regresi login → API dengan cookie sesi.
- **2026-11-30** — Gelombang 10a: dashboard adaptif per peran (`GET /api/v1/dashboard/summary` —
  stok, pagu, antrean approval, transit; cache 5 menit per fasilitas+peran+izin, ChartJS hanya
  non-Pustu) + saldo lot (`GET /api/v1/stock-lots`, filter state/ED/cari, `has_stock`, sort
  whitelist) dan detail lot + 50 mutasi ledger; halaman `/stok`, `/stok/{lot}`, dashboard baru; 15
  test.
- **2026-11-30** — Gelombang 8: ANN backprop PHP murni `12-x-1` (sigmoid, LR 0,1, early-stop),
  dataset snapshot + hash, queue `TrainDrugModel`, metrik MSE/RMSE/MAPE/SMAPE, backtest TEST +
  prediksi LIVE, guard histori <12 bulan, permission `forecast.train`; 5 test.
- **2026-11-30** — Gelombang 7: karantina (state QUARANTINE + label QRN), retur PBF (`RETURN_OUT`,
  draft→approved→shipped→completed), pemusnahan (hanya QUARANTINE, BA 2 saksi, `DESTRUCTION`,
  approve Admin); 6 test.
- **2026-11-30** — Gelombang 6: RKO (`A=(B+C+D)−E` dari pemakaian 12 bln + stok, batas 12 bulan,
  dedup per tahun), status draft→submitted→verified/rejected→sent, verifikasi Admin + SoD, reject
  wajib alasan; 6 test.
- **2026-11-30** — Gelombang 5: LPLPO dari agregasi ledger+usage (rumus Juknis), konsolidasi
  sub-unit dengan snapshot, exclusion in-transit, SoD approve, granted quantity; 5 test.
- **2026-11-30** — Gelombang 4: pemakaian (lot lock, ledger `USAGE`, tolak saldo kurang/lintas
  fasilitas) + opname berjenjang (draft→pending→approved, SoD, `OPNAME_ADJ` +/−, penolakan lintas
  fasilitas); 6 test.
- **2026-11-30** — Gelombang 3: permintaan (VIA_IFK, induk langsung, SoD), SBBK (FEFO,
  override+alasan, in-transit, ledger OUT), BAST (`DISTRIBUTION_IN` + `SHORTAGE`, discrepancies,
  status distribusi/permintaan); 6 test.
- **2026-11-30** — Gelombang 2: PO (BR-04 channel check, pagu committed, SoD, nomor
  `PO-DINKES01-0001/2026`) + penerimaan (draft → verify, posting `stock_lots`/`stock_ledger`
  ber-lock, ED `YYYY-MM` → akhir bulan, tolak batch kedaluwarsa, PO partial/closed, budget actual);
  6 test.
- **2026-11-30** — Gelombang 1: Sanctum (token 24 jam), envelope `{data,meta}`/`{message,errors}`, 8
  endpoint master + auth, 8 FormRequest, `AuditLogger`, throttle 60/menit (login 5/menit); 8 test
  API.
- **2026-11-30** — RBAC: 41 Policy (`BaseResourcePolicy` + 40 per model, auto-discovery),
  `FacilityScope` enum, `FacilityAccess` (ALL/IFK/OWN_CHILD/OWN; tulis ke anak hanya alur
  distribusi), `FacilityQuery::apply()` untuk filter daftar, SoD maker≠checker; 5 test.

### Blade & komponen

- **2026-12-06** — Filter halaman `/distribusi` dan `/distribusi/in-transit`: fasilitas asal/tujuan
  (remote search `/api/v1/facilities`), sumber dana (`/api/v1/fund-sources`), serta rentang tanggal
  terbit (`from`/`to` → `whereDate(issued_at)` di `DistributionController::index`, baru untuk
  `fund_source_id`). `data-table` mendukung tipe filter `date` (Preline datepicker + event
  `change.hs.datepicker`, reset ikut `clearFilters`); kalender filter diberi `z-[60]` lewat prop
  baru `calendarClass` di `x-inputs.date` agar tampil di atas panel overflow `z-50` (kalender
  di-append ke `<body>` tanpa z-index bawaan); key baru di `lang/id/distribution.php`; test API
  filter + render halaman.
- **2026-12-04** — Global search: palette `Ctrl/Cmd+K` kini memanggil `GET /api/v1/search?q=`
  (agregat 19 grup: obat, fasilitas, supplier, sumber dana, lot stok, PO, penerimaan, permintaan,
  SBBK, BAST, pemakaian, opname, LPLPO, RKO, forecast, karantina, retur, pengguna, audit). Grup
  hanya muncul bila `viewAny` diizinkan; baris ber-`facility_id` memakai `FacilityQuery::apply()`
  (SBBK/BAST/permintaan memakai scope pengirim–penerima). Batas 5 item/grup, debounce 250 ms,
  navigasi panah + Enter, label grup lewat `js.search_groups`; `GlobalSearchTest` 6 test.
- **2026-12-04** — Komponen reusable `x-tabs` berbasis Preline HSTabs: varian underline,
  underline-bar, segmented, card; orientasi horizontal/vertikal; alignment, scrollable, equal-width,
  ikon, badge, disabled state; pasangan tab-panel komposisional dengan ARIA; galeri dan regression
  tests.
- **2026-12-03** — Dashboard informatif: rombak `dashboard.blade.php` menjadi baris KPI bergaya
  tautan (ikon + hover), panel peringatan gabungan (near-ED kritis ≤60 hari, kedaluwarsa, stok <
  minimum, transit >7 hari, dokumen menunggu, karantina), grafik tren mutasi & pemakaian 6 bulan
  (`usageTrendChart`, bar masuk/keluar + garis pemakaian), sebaran ED kini dirender untuk semua
  peran (ChartJS untuk Pustu di dashboard), feed aktivitas terbaru dari `audit_logs`, dan kartu
  kesehatan operasional (varians opname, fill-rate LPLPO, MAPE forecast). `DashboardSummary`
  menambah `alerts()`, `usageTrend()` (agregasi bulanan di PHP, portabel), `recentActivity()`,
  `operationalHealth()`; semua gated izin, scope fasilitas, cache 5 menit (kunci kini per bulan).
  Label chart lewat `trans()`; guard ukuran/waktu Pustu tetap diuji. Test penyesuaian
  (`PustuNfrTest`/`StockPagesTest` kini mengizinkan grafik di dashboard Pustu).
- **2026-12-02** — Gelombang 11: notifikasi real-time dengan Laravel Reverb. `AppNotification`
  (kanal `database` + `broadcast`) menyimpan payload ber-key bahasa; `NotificationDispatcher`
  memilih penerima berbasis permission + isolasi fasilitas, menghormati preferensi
  (`notify_approval`, `notify_near_ed`, `notify_in_transit`), dan mengecualikan pembuat (SoD). Hook
  di transisi PO, penerimaan, permintaan, opname, LPLPO, RKO, SBBK, BAST, retur, pemusnahan; alert
  terjadwal `FlagNearEd`/`AgeInTransit`. API `/api/v1/notifications` (+`/unread-count`,
  `/{id}/read`, `/read-all`) dan halaman `/notifikasi`. Bell header memakai Echo/Reverb (dimuat
  lazy) dengan fallback polling `unread-count`.
- **2026-12-02** — `data-table`: searchbar lebih lebar dan semua filter memakai `x-inputs.select`
  (Preline Advanced Select); filter ≥3 diringkas ke panel "Filter" berbadge jumlah filter aktif
  (plus reset/tutup). Halaman stok: filter fasilitas untuk user Dinas memakai remote search
  (`apiUrl=/api/v1/facilities`, pencarian + infinite scroll; opsi mengikuti `FacilityAccess`; gudang
  IFK/PKM/Pustu/RS tanpa filter) dan kolom "Nama Obat" dua baris lewat renderer `stacked` (nama
  dagang, fallback generik + generik).
- **2026-12-01** — NFR: guard append-only `StockLedger` di level model (pelengkap trigger MySQL),
  test akurasi ANN (MAPE/SMAPE + backtest), dan smoke test Pustu (payload <500 KB, respons <5 dtk,
  tanpa ChartJS). Prosedur Lighthouse dan konkurensi MySQL didokumentasikan di
  `docs/nfr-verification.md`.
- **2026-12-01** — Ekspor dokumen: PDF A4 landscape (kop, nomor, QR via `bacon/bacon-qr-code`, meta,
  tabel, total, tanda tangan) dan XLSX (maatwebsite/excel) untuk PO, SBBK, BAST, LPLPO, RKO, dan BA
  Opname. `DocumentExportData` menyusun kolom+format, `DocumentExportController` menjaga Policy yang
  sama dengan halaman detail; tombol unduh tersedia di setiap halaman detail.
- **2026-12-02** — Halaman Profil & Pengaturan per pengguna: `/profil` (avatar via disk privat
  `AttachmentStore`, nama/email/telepon/jabatan + audit `user.profile_updated|avatar_*`) dan
  `/pengaturan` (ubah kata sandi lewat Fortify, 2FA aktivasi QR/konfirmasi/recovery dengan guard
  `password.confirm`, daftar sesi token + keluarkan semua, preferensi notifikasi & tampilan di
  `users.preferences`). Migrasi `add_settings_columns_to_users_table` (phone, job_title,
  avatar_path, preferences json), helper `User::preference/setPreferences/resolvedPreferences`,
  komponen Alpine `profilePage`/`settingsPage`, dan dropdown header (Profil/Pengaturan) kini aktif
  dengan avatar. Passkey masih backlog (User belum implement kontrak PasskeyUser).
- **2026-12-04** — Halaman `/peran` dirapikan: role dipilih lewat klik baris tabel (bukan select),
  editor permission menampilkan 25 modul dengan kolom deskripsi dari `PermissionCatalog`, pencarian
  permission, filter "Hanya dipilih", pilih semua/kosongkan, dan status terkunci `admin_dinas`.
  `data-table` mendapat prop `row-click-action` (aksi baris via klik/Enter tanpa mengganggu tombol
  aksi). `RolePermissionTest` menambah verifikasi label/deskripsi permission.
- **2026-12-04** — Modul Peran & Izin (`/peran`, khusus Admin Dinas): permission `role.*` baru di
  seeder hanya untuk `admin_dinas`; API `roles` (CRUD role custom) + `permissions` (daftar existing
  per modul) + `PUT roles/{role}/permissions` (sync dalam transaksi); guardrail: 8 role bawaan tidak
  dapat diubah/dihapus, permission `admin_dinas` dikunci, `role.*` tidak dapat diberikan ke role
  lain, role terpasang ke user tidak dapat dihapus (semua 422), audit
  `role.created|updated| deleted|permissions_synced`; halaman dengan `data-table` + `form-async` +
  matriks checkbox (`role-matrix`); `RolePermissionTest` 8 test. Catatan: DB lama wajib menjalankan
  ulang `RolePermissionSeeder` agar `role.*` masuk ke `admin_dinas` (tanpa itu `/peran` 403).
- **2026-12-04** — Halaman `/peran` dirombak: tambah dan edit role memakai satu modal
  (`role-editor`) berisi nama + matriks permission; simpan mengirim `name` + `permissions` dalam
  satu request, `POST/PUT roles` menyinkronkan keduanya dalam transaksi, role bawaan non-admin boleh
  ubah permission tanpa ganti nama, `admin_dinas` tetap terkunci.
- **2026-12-01** — Gelombang 10i: halaman Pengguna (`/pengguna`, `form-async` tambah/ubah, peran
  checkbox, fasilitas/status/risiko/whitelist, soft delete bukan akun sendiri) dan Audit Trail
  (`/audit`, `/audit/{log}`) read-only dengan isolasi fasilitas, filter grup/aksi, serta detail
  payload sebelum/sesudah. API baru `users` (index/store/update/destroy) + `audit-logs`
  (index/show), audit `user.created|updated|deleted`, dan `data-table` mendukung
  `default-direction`.
- **2026-12-01** — Gelombang 10h: halaman LPLPO (`/lplpo`, bulanan/triwulan, approval pemberian per
  baris), RKO (`/rko`, mode otomatis & manual, ajukan/verifikasi/tolak/kirim, `rkos.created_by`),
  dan Prediksi ANN (`/prediksi`, training queue, metrik/log/run, prediksi, polling). Backend: LPLPO
  triwulan menjumlah 3 bulan, `lplpo-sheet` mendukung kolom pemberian, RKO `distinct` drug +
  `created_by`, filter pencarian LPLPO/RKO/forecast, `forecast.read` untuk Pustu, dan format
  `percent` pada `data-table`.
- **2026-12-01** — Gelombang 10g: halaman Pemakaian (`/pemakaian`, form batch atomik, detail dengan
  void ber-alasan) dan Opname (`/opname`, form baris dinamis, detail readonly, foto bukti). Backend:
  `POST /api/v1/usages/batch`, `POST /api/v1/usages/{usage}/void` + permission `usage.void` + kolom
  `voided_*` + ledger `USAGE_VOID`; void dikecualikan dari LPLPO/RKO/forecast; IFK hanya
  rusak/ED/susut; daftar pemakaian `R (Own)`; opname draft `PUT`/`DELETE` (pembuat, snapshot sistem
  dihitung ulang), alasan opsional saat selisih 0, dan foto bukti privat. `line-items` menambah
  kolom `photo`, `computed difference`, format `signed_qty`, serta `fund_source_id` pada lot.
- **2026-12-01** — Gelombang 10f: halaman Permintaan (`/permintaan`, buat/ubah, detail), SBBK
  (`/distribusi`, buat, in-transit, detail), dan BAST (`/bast`, buat, detail) dengan controller Web
  terpisah, `request-form`/`request-detail`/`distribution-form`, dan navigasi distribusi aktif.
  `line-items` mendapat kolom `lot` (FEFO otomatis, override batch + alasan wajib, konteks
  fasilitas/sumber dana via `setContext`, `showWhen`) serta `isVisible` untuk kolom kondisional.
  Backend: scoping daftar permintaan menyertakan `parent_facility_id`, `kepala_gudang` boleh
  menyetujui permintaan masuk, approve mengisi `qty_approved_base`, daftar SBBK membawa
  `in_transit_days`, BAST memuat relasi fasilitas dan policy view berlaku untuk pengirim & penerima,
  relasi `Distribution::bast()`/`inTransit()` diperbaiki (`hasOne`).
- **2026-12-01** — Modul penyimpanan lampiran privat: `AttachmentStore` (disk `local`, validasi
  PDF/JPG/PNG maks. 5 MB, berkas yatim dihapus saat gagal), unggah BAST bertanda tangan lewat
  `multipart/form-data`, dan `GET /api/v1/bast/{bast}/signed-file` yang dijaga Policy + sanitasi
  nama berkas.
- **2026-12-01** - Gelombang 10d: halaman Penerimaan (`/penerimaan`, `/penerimaan/buat`, detail)
  memakai `data-table` server, `doc-header`, `confirm-approve`, `button` loading-bind;
  `receipt-form` mem-prefill baris dari PO (sisa qty, kemasan, harga) dan `receipt-detail`
  memposting lewat konfirmasi inline dengan catatan SoD. Backend: `ReceiptRequest` + `ReceiptPoster`
  menolak penerimaan melebihi sisa PO (validasi per field + guard row lock) dan `po_item_id` lintas
  PO; item `condition=damaged` masuk lot `QUARANTINE` + label `QRN` sesuai BR-08. `line-items`
  menambah tipe kolom `month` dan properti `sync`/`syncDefaults` (faktor kemasan) serta `setRows()`
  untuk prefill; data demo menambah 1 penerimaan rusak; 10 test baru (4 guard API + 6 halaman) + 1
  test komponen.
- **2026-12-01** - Gelombang 10e: aksi hapus master data (obat, supplier, fasilitas, sumber dana,
  pagu) dengan permission `*.delete`; komponen reusable `confirm-dialog` (Preline overlay, `ask`
  menerima `task` async, label `components.confirm_dialog` + `js.confirm`) dipasang di layout dan
  dipakai `data-table` lewat aksi `delete`; `MasterDataDeletion` menolak 422 bila record sudah
  direferensikan transaksi (pesan di `lang/id/master.php`) sehingga riwayat dokumen dan ledger tetap
  utuh; 8 test API baru + 1 test halaman (ditambah perluasan test read-only).
- **2026-12-01** - `x-inputs.number` mendukung prop `variant` (`default` = input lebar + tombol
  kecil terpisah, `horizontal` = tombol menempel di kanan seperti sebelumnya, `compact` = tombol di
  kiri/kanan); default `horizontal` agar pemakaian lama tidak berubah; galeri menampilkan tiga
  varian; test urutan tombol per varian ditambahkan.
- **2026-12-01** - `line-items` mendukung input angka dan rupiah: kolom `number` memakai komponen
  `x-inputs.number` (Preline Input Number, integer; init dinamis lewat `x-preline:input-number` dan
  sinkronisasi `change.hs.inputNumber`, `variant="horizontal"` default, `size="md"` + `full-width`
  agar sejajar kontrol lain), kolom `currency` memakai komponen baru `x-inputs.rupiah` +
  `rupiahInput` (integer, pemisah ribuan, hidden value numerik, `x-modelable`); PO memakai
  `currency` untuk harga satuan dan qty integer; galeri menambah contoh rupiah; test komponen rupiah
  ditambahkan.
- **2026-12-01** - `line-items` memakai Preline Advanced Select untuk kolom `select`/`async-select`
  lewat mode ekspresi `x-preline:select` (`addOption`/`removeOption` + `setValue`, config diteruskan
  ke konstruktor); opsi async dan nilai edit tetap sinkron; error server dipetakan ke `formErrors`
  (bug `$root.errors` diperbaiki) + `aria-describedby`; `preline_select_config()` dipakai bersama
  `x-inputs.select`; demo galeri select + async select; test helper config ditambahkan.
- **2026-12-01** - Directive `x-preline` (`resources/js/components/preline-bind.js`): plugin Preline
  untuk node hasil `x-for`/`x-if`/`x-html` — instance per elemen, `destroy()` saat Alpine melepas
  node, dropdown `dropdownScope:"window"` dibersihkan manual; galeri "Preline di DOM dinamis"
  (tambah/hapus baris, reset nilai via `setValue`); 3 assertion.
- **2026-12-01** - `x-button` mendukung `loading-bind` (ekspresi Alpine): spinner + `loading-text`
  otomatis, `aria-busy` terikat, slot normal disembunyikan saat memproses. Footer form PO, tombol
  aksi detail PO (ajukan/setujui/batalkan + konfirmasi), dan tombol retry stok memakai komponen ini;
  markup tombol manual dihapus.
- **2026-11-30** - Refactor PO: header memakai `x-inputs.select/text/textarea` (error 422 otomatis
  dari scope Alpine, prefill via `HSSelect.setValue`), baris item diekstrak ke komponen `line-items`
  (baris dinamis, opsi async kemasan, kolom computed + total) dan dipakai juga di galeri komponen.
- **2026-11-30** - Gelombang 10c: halaman Purchase Order (`/purchase-order`, `/purchase-order/buat`,
  detail, ubah) dengan `po-form` (item dinamis, kemasan per obat, total & sisa pagu real-time,
  validasi kanal) dan `po-detail` (ajukan/setujui/batalkan dengan konfirmasi inline, SoD
  pembuat≠penyetuju); palette Ctrl/Cmd+K menautkan Stok, Obat, dan PO; 5 test.
- **2026-11-30** - Gelombang 10b: halaman master data `/obat`, `/supplier`, `/sumber-dana` (+kartu
  pagu & form pagu), `/fasilitas` dengan `data-table` server mode; `form-async` mendukung mode ubah
  (`openFor`, method PUT, trigger opsional, isi switch hidden+checkbox); endpoint fasilitas memuat
  relasi induk; 5 test.
- **2026-11-30** - Input pilihan & keamanan: `inputs/radio` (radio group + deskripsi),
  `inputs/switch` (role switch, hidden value 0/1), `inputs/strong-password` (strip kekuatan, hints
  Indonesia, show/hide, `checksExclude`); plugin `strong-password`; galeri "Pilihan & keamanan"; 7
  assertion.
- **2026-11-30** — Input lanjutan: `inputs/file` (Dropzone, preview/progress/remove),
  `inputs/file-picker` (input-style single file), `inputs/image` (avatar single image),
  `inputs/number` (compact, min/max/step), `inputs/combobox` (autocomplete + hidden value),
  `inputs/pin` (hidden gabungan); plugin Preline file-upload/input-number/pin-input/combobox +
  Dropzone global; galeri "Advanced inputs"; 12 assertion.
- **2026-11-30** — Batch 3: `stock-picker-fefo` (urutan ED, override batch wajib alasan),
  `lplpo-sheet` (gudang + sub-unit, total, rumus SO), `receive-check` (SBBK penuh/parsial, selisih +
  alasan, ringkasan), `opname-form` (sistem/fisik/selisih, alasan wajib, foto opsional, alur
  Pustu→PKM), `forecast-card` (MAPE/SMAPE/RMSE/MSE, sparkline SVG, tabel run, prediksi, blok histori
  <12 bulan); galeri + 8 assertion; 6 test.
- **2026-11-30** — Batch 2: `data-table` 2 mode (server pagination/sort/search/filter via API;
  simple fetch-all + filter lokal), skeleton 5–8/3 baris, empty/error+retry, renderer
  `text/mono/date/datetime/qty/currency/boolean/enum/badge_ed/badge_stock/actions`, event
  `table-action`; `form-async` modal Preline + Axios (422 per field, anti double-submit,
  `form-success`, reset select); toast host global; galeri diperluas; 6 test.
- **2026-11-30** — Batch 1: layout dinamis (topbar <1600px, sidebar + topbar ≥1600px; global search
  Ctrl/Cmd+K, notifikasi, user menu), input text/email/password/textarea/checkbox/select/date,
  button, feedback, badge ED/stok, pagu-meter, doc-header, confirm-approve; `enum_label()` +
  `lang/id/enums.php`, session API `statefulApi()`, galeri `/dev/components`, 5 test.
- **2026-11-30** — Halaman login Blade AJAX: layout guest, form Alpine + Axios `POST /login`, error
  422/429/419 Bahasa Indonesia, toggle kata sandi Preline, tombol Google placeholder;
  `Fortify::authenticateUsing` menyamakan aturan API (whitelist + status aktif), listener
  `RecordUserLogin` menulis `last_login_*` + audit `AUTH/login.success`; `/` → `/dashboard`,
  dashboard placeholder; 9 test.

### Data demo

- **2026-11-30** — Data demo hybrid (Node → JSON → `FakeDemoSeeder`): 24 bulan transaksi (8 PO, 9
  penerimaan, 32 permintaan/SBBK/BAST, 768 pemakaian, opname, LPLPO, RKO, karantina/retur/musnah)
  lewat service domain; perintah `forecast:train` (queue/sync); nomor dokumen menyertakan kode
  fasilitas agar unik global; seed 8 dtk; 3 test command.
