# Database Schema — Ruang Obat

Versi: 1.2 (2026-11-30) | Rujukan: `PRD.md` v1.4, `Tech-Stack.md` v1.4 | Status: Draft untuk Verifikasi

> Konvensi mengikat. Semua mutasi stok = append-only ledger. Uang & kuantitas pakai `DECIMAL`, bukan float.

## 1. Konvensi

- Engine `InnoDB`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- **Target DB production = MySQL 8 / MariaDB 10.6+. Development & test = SQLite** (keputusan 2026-11-30). Konsekuensi mengikat: migrasi dan query wajib portabel — jangan pakai `ENUM` MySQL, generated column, `SIGNAL SQLSTATE`, atau sintaks `ALTER` khusus MySQL tanpa guard `DB::getDriverName()`. Trigger immutable ledger (`BEFORE UPDATE/DELETE`) hanya dibuat untuk driver MySQL; di SQLite dijaga di layer aplikasi + test. Verifikasi akhir constraint wajib dijalankan di MySQL sebelum rilis.
- PK `BIGINT UNSIGNED AUTO_INCREMENT`. FK wajib index.
- Timestamp `created_at`, `updated_at`; soft delete (`deleted_at`) **hanya** untuk tabel master.
- Tabel transaksi dan ledger **tidak** boleh soft delete / update / delete baris.
- Kuantitas stok: `DECIMAL(18,4)` dalam base unit. Harga: `DECIMAL(18,2)`. Rasio konversi: `DECIMAL(12,4)`.
- Semua tabel transaksi wajib kolom `facility_id` (isolasi RBAC) dan `created_by`.
- Enum disimpan sebagai `VARCHAR(32)` + validasi aplikasi (hindari `ALTER` enum panjang).
- Kolom turunan (`provision_base`, `stock_end_base`, `diff_base`, `need_base`, `days_in_transit`) disimpan sebagai **kolom biasa** (bukan generated column) karena SQLite tidak mendukungnya; dihitung di service saat menulis dan diverifikasi test.
- CHECK constraint DB-level (`budgets`, `purchase_order_items`, `stock_lots`, `distribution_items`, `stock_opname_lines`) dan trigger immutable `stock_ledger` hanya dibuat untuk MySQL/MariaDB pada migrasi `2026_11_30_153200_add_integrity_constraints`; di SQLite ditegakkan di layer aplikasi + test.
- Nama tabel snake_case plural.

## 2. Enum Referensi

**Aturan penamaan:** semua nama kolom dan nilai enum berbahasa Inggris. Kode institusi Indonesia (`DINKES`, `PKM`, dst) dipertahankan karena merupakan identitas resmi/Satker. Istilah Indonesia hanya muncul di label tampilan (§2.1).

| Domain                           | Nilai                                                                                                                                                      |
| :------------------------------- | :--------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `facilities.type`                | `DINKES`, `RS`, `PKM`, `PUSTU`, `PUSKEL`, `POLINDES`, `POSYANDU`                                                                                           |
| `fund_sources.owner_type`        | `DINKES`, `RS`, `PKM`                                                                                                                                      |
| `fund_sources.tipe_penyaluran`   | `VIA_IFK`, `SELF_MANAGED`                                                                                                                                  |
| `purchase_orders.status`         | `draft`, `submitted`, `approved`, `partial`, `closed`, `cancelled`                                                                                         |
| `purchase_orders.source_channel` | `VIA_IFK`, `SELF_MANAGED`                                                                                                                                  |
| `stock_requests.status`          | `draft`, `submitted`, `approved`, `rejected`, `shipped`, `received`                                                                                        |
| `stock_requests.request_type`    | `ROUTINE`, `PROGRAM`                                                                                                                                       |
| `distributions.status`           | `draft`, `issued`, `in_transit`, `partially_received`, `received`, `cancelled`                                                                             |
| `rkos.status`                    | `draft`, `submitted`, `verified`, `rejected`, `sent`                                                                                                       |
| `opnames.status`                 | `draft`, `pending`, `approved`, `rejected`                                                                                                                 |
| `stock_ledger.doc_type`          | `RECEIPT`, `DISTRIBUTION_OUT`, `DISTRIBUTION_IN`, `USAGE`, `OPNAME_ADJ`, `RETURN_OUT`, `RETURN_IN`, `DESTRUCTION`, `TRANSIT_OUT`, `TRANSIT_IN`, `SHORTAGE` |
| `stock_lots.state`               | `AVAILABLE`, `IN_TRANSIT`, `QUARANTINE`, `DESTROYED`, `RETURNED`                                                                                           |
| `usages.activity_type`           | `prescription`, `procedure`, `outreach`, `damaged`, `expired`, `shrinkage`                                                                                 |
| `bast_discrepancies.reason`      | `damaged`, `lost`, `short_shipped`                                                                                                                         |
| `receipt_items.condition`        | `good`, `damaged`                                                                                                                                          |
| `returns.status`                 | `draft`, `approved`, `shipped`, `completed`                                                                                                                |
| `lplpo_reports.period_type`      | `MONTHLY`, `QUARTERLY`                                                                                                                                     |
| `users.risk_role`                | `SENSITIVE`, `OPERATOR` (menentukan wajib/opsional 2FA)                                                                                                    |
| `audit_logs.event_group`         | `AUTH`, `PO`, `RECEIPT`, `DISTRIBUTION`, `BAST`, `USAGE`, `OPNAME`, `RETURN`, `DESTRUCTION`, `MASTER`                                                      |

### 2.1 Display Label Mapping (UI & cetak)

Nilai enum tetap Inggris di DB; label Indonesia dipakai di UI, PDF, dan cetak dokumen. Contoh pemetaan wajib:

| Domain                       | Nilai DB        | Label Indonesia         |
| :--------------------------- | :-------------- | :---------------------- |
| facilities.type              | `DINKES`        | Dinas Kesehatan         |
| facilities.type              | `RS`            | Rumah Sakit             |
| facilities.type              | `PKM`           | Puskesmas Induk         |
| facilities.type              | `PUSTU`         | Puskesmas Pembantu      |
| facilities.type              | `PUSKEL`        | Puskesmas Keliling      |
| facilities.type              | `POLINDES`      | Pondok Bersalin Desa    |
| facilities.type              | `POSYANDU`      | Posyandu                |
| fund_sources.tipe_penyaluran | `VIA_IFK`       | Disalurkan via IFK      |
| fund_sources.tipe_penyaluran | `SELF_MANAGED`  | Mandiri (BLUD/Kapitasi) |
| purchase_orders.status       | `submitted`     | Diajukan                |
| purchase_orders.status       | `approved`      | Disetujui               |
| purchase_orders.status       | `partial`       | Diterima Sebagian       |
| stock_requests.status        | `submitted`     | Diajukan                |
| stock_requests.status        | `received`      | Diterima                |
| rkos.status                  | `submitted`     | Diajukan                |
| rkos.status                  | `verified`      | Diverifikasi            |
| rkos.status                  | `sent`          | Terkirim                |
| lplpo_reports.period_type    | `MONTHLY`       | Bulanan                 |
| lplpo_reports.period_type    | `QUARTERLY`     | Triwulan                |
| usages.activity_type         | `prescription`  | Resep                   |
| usages.activity_type         | `procedure`     | Tindakan                |
| usages.activity_type         | `outreach`      | Luar Gedung             |
| usages.activity_type         | `shrinkage`     | Susut                   |
| bast_discrepancies.reason    | `short_shipped` | Kurang Kirim            |

Implementasi: satu file `lang/id/enums.php` + helper `enum_label()`, agar tidak ada string Indonesia yang di-hardcode di Blade.

## 3. Master & Identitas

### 3.1 `facilities`

| Kolom          | Tipe                          | Keterangan                    |
| :------------- | :---------------------------- | :---------------------------- |
| id             | bigint PK                     |                               |
| code           | varchar(32) unique            | kode fasilitas/Satker         |
| name           | varchar(150)                  |                               |
| type           | varchar(32)                   | lihat enum                    |
| parent_id      | bigint nullable FK→facilities | root = NULL (Dinkes)          |
| is_blud        | boolean default false         | menentukan jalur SELF_MANAGED |
| emonev_account | varchar(100) nullable         | akun e-Monev                  |
| address, phone | varchar nullable              |                               |
| is_active      | boolean default true          |                               |
| timestamps     |                               |                               |

Index: `(parent_id)`, `(type, is_active)`.

### 3.2 `users` — Laravel default + Fortify (jangan susun ulang)

**Keputusan:** pertahankan migrasi bawaan `create_users_table`; semua kebutuhan aplikasi ditambah lewat migrasi terpisah (`add_profile_fields_to_users_table`). Jangan edit file migrasi bawaan Laravel.

Kolom bawaan (tidak berubah): `id, name, email (unique), email_verified_at, password, remember_token, timestamps`.

Kolom Fortify (ditambah oleh Fortify, disimpan di `users`):

| Kolom                     | Tipe                           | Keterangan                    |
| :------------------------ | :----------------------------- | :---------------------------- |
| two_factor_secret         | text nullable (encrypted)      | TOTP secret, cast `encrypted` |
| two_factor_recovery_codes | text nullable (encrypted JSON) | hashed sekali pakai           |
| two_factor_confirmed_at   | timestamp nullable             | 2FA aktif                     |

Kolom aplikasi (migrasi terpisah):

| Kolom                        | Tipe                           | Keterangan                           |
| :--------------------------- | :----------------------------- | :----------------------------------- |
| facility_id                  | bigint FK→facilities           | isolasi RBAC (index)                 |
| google_id                    | varchar(64) nullable unique    | Socialite                            |
| is_whitelisted               | boolean default false          | FR-01                                |
| status                       | varchar(16) default `pending`  | `pending`,`active`,`suspended`       |
| risk_role                    | varchar(16) default `OPERATOR` | `SENSITIVE`/`OPERATOR` → penentu 2FA |
| last_login_at, last_login_ip | timestamp/varchar(45) nullable | audit auth                           |
| deleted_at                   | timestamp nullable             | soft delete, jejak audit tetap       |

Perubahan pada kolom bawaan:

- `password` → **tetap NOT NULL** (keputusan 2026-11-30). Login utama Google OAuth; akun break-glass wajib punya hash (bcrypt/argon2). Tidak dijadikan nullable agar skema dev (SQLite) dan production (MySQL) identik — SQLite tidak mendukung `ALTER COLUMN`.
- `remember_token` → biarkan (dipakai session "remember me").

Catatan:

- `two_factor_required` **tidak** disimpan sebagai kolom; diturunkan dari `risk_role` di Policy agar tidak ada data ganda.
- Tabel `two_factor_recovery_codes` terpisah **tidak dibuat** (dipakai Fortify JSON column).
- Wajib pakai `laravel/fortify` + `laravel/socialite` (lihat `Tech-Stack.md` §2).

### 3.3 `sessions` (bawaan Laravel)

`id (varchar PK), user_id nullable index, ip_address, user_agent, payload longtext, last_activity int`. Tidak diubah. Untuk API stateless, token disimpan di `personal_access_tokens` (Sanctum, bawaan).

### 3.4 RBAC (Spatie)

`roles`, `permissions`, `model_has_roles`, `role_has_permissions`, `model_has_permissions` (bawaan package). Tambah kolom `facility_scope` varchar(16) pada `model_has_roles` bila perlu scope per fasilitas.

### 3.5 `fund_sources`

| Kolom           | Tipe               | Keterangan                   |
| :-------------- | :----------------- | :--------------------------- |
| id              | bigint PK          |                              |
| code            | varchar(32) unique | `APBD_I`, `DAK`, `BLUD`, dst |
| name            | varchar(100)       |                              |
| tipe_penyaluran | varchar(16)        | `VIA_IFK`/`SELF_MANAGED`     |
| owner_type      | varchar(16)        | `DINKES`,`RS`,`PKM`          |
| is_active       | boolean            |                              |
| timestamps      |                    |                              |

### 3.6 `budgets`

`id, year smallint, fund_source_id FK, facility_id FK, pagu DECIMAL(18,2), committed DECIMAL(18,2) default 0, actual DECIMAL(18,2) default 0, timestamps`.
Unique `(year, fund_source_id, facility_id)`. Cek `committed >= 0 AND actual >= 0`.

### 3.7 `suppliers`

`id, name, pbf_license_no, cdob_cert_no, address, phone, email, is_active, timestamps, deleted_at`. Index `(is_active)`.

### 3.8 `drugs`

| Kolom                                           | Tipe                    | Keterangan                |
| :---------------------------------------------- | :---------------------- | :------------------------ |
| id                                              | bigint PK               |                           |
| kfa_bza_code                                    | varchar(8) nullable     | 91xxxxxx                  |
| kfa_pov_code                                    | varchar(8) nullable     | 92xxxxxx (perencanaan)    |
| kfa_poa_code                                    | varchar(8) nullable     | 93xxxxxx                  |
| kfa_poak_code                                   | varchar(8) nullable     | 94xxxxxx (kemasan)        |
| generic_name                                    | varchar(200)            |                           |
| brand_name                                      | varchar(200) nullable   |                           |
| strength, dosage_form, ucum_unit                | varchar                 |                           |
| category                                        | varchar(100)            | farmakologi/program       |
| abc_class, ven_class                            | varchar(1) nullable     | A/B/C, V/E/N              |
| is_lasa, is_high_alert, is_narcotic, is_vaccine | boolean default false   |                           |
| min_stock_base                                  | DECIMAL(18,4) default 0 |                           |
| near_ed_months                                  | smallint default 6      | configurable per kategori |
| is_active                                       | boolean                 |                           |
| timestamps + deleted_at                         |                         |                           |

Index: `(generic_name)`, `(kfa_poak_code)`, `(is_active)`.

### 3.9 `drug_packagings` (konversi per-SKU)

| Kolom               | Tipe                               | Keterangan                     |
| :------------------ | :--------------------------------- | :----------------------------- |
| id                  | bigint PK                          |                                |
| drug_id FK          |                                    |                                |
| level               | smallint                           | 1=dus,2=box,3=strip,4=tablet   |
| unit_name           | varchar(50)                        |                                |
| qty_in_base         | DECIMAL(12,4)                      | total base unit pada level ini |
| parent_id           | bigint nullable FK→drug_packagings | hierarki kemasan               |
| is_default_purchase | boolean                            | level untuk PO                 |

Unique `(drug_id, level, unit_name)`.

### 3.10 `drug_prices`

`id, drug_id FK, fund_source_id FK, price DECIMAL(18,2), valid_from date, valid_to date nullable, timestamps`. Index `(drug_id, fund_source_id, valid_from)`.

## 4. Pengadaan

### 4.1 `purchase_orders`

| Kolom                                     | Tipe                                  | Keterangan                       |
| :---------------------------------------- | :------------------------------------ | :------------------------------- |
| id                                        | bigint PK                             |                                  |
| facility_id FK                            |                                       | IFK atau RS/PKM (SELF_MANAGED)   |
| fund_source_id FK                         |                                       |                                  |
| po_number                                 | varchar(50) unique per facility+tahun |                                  |
| external_sp_no                            | varchar(100) nullable                 | Surat Pesanan e-Katalog          |
| dpa_ref                                   | varchar(100) nullable                 |                                  |
| supplier_id FK                            |                                       |                                  |
| rko_id nullable FK→rkos                   |                                       |                                  |
| source_channel                            | varchar(16)                           | `VIA_IFK`/`SELF_MANAGED`         |
| status                                    | varchar(16)                           | enum                             |
| total_amount                              | DECIMAL(18,2)                         |                                  |
| created_by, approved_by nullable FK→users |                                       | SoD: `created_by <> approved_by` |
| approved_at                               | timestamp nullable                    |                                  |
| notes                                     | text nullable                         |                                  |
| timestamps                                |                                       |                                  |

Index: `(facility_id, status)`, `(fund_source_id)`.

### 4.2 `purchase_order_items`

`id, purchase_order_id FK, drug_id FK, packaging_id FK, qty_pack DECIMAL(18,4), qty_base DECIMAL(18,4), unit_price DECIMAL(18,2), subtotal DECIMAL(18,2), received_base DECIMAL(18,4) default 0`.
Cek `qty_base >= 0 AND received_base <= qty_base`.

### 4.3 `receipts`

`id, facility_id FK, purchase_order_id FK nullable, receipt_number unique, supplier_id FK, invoice_no, received_at date, status varchar(16) (`draft`,`posted`), total_amount, created_by, verified_by nullable, verified_at nullable, timestamps`.

Draft hanya boleh dihapus oleh `created_by` (policy + permission `receipt.delete`); status `posted` permanen karena sudah menulis `stock_ledger`.

### 4.4 `receipt_items`

| Kolom                  | Tipe          | Keterangan                  |
| :--------------------- | :------------ | :-------------------------- |
| id                     | bigint PK     |                             |
| receipt_id FK          |               |                             |
| po_item_id FK nullable |               |                             |
| drug_id FK             |               |                             |
| batch_no               | varchar(64)   | FR-13                       |
| expired_date           | date          | ED; `YYYY-MM` = akhir bulan |
| qty_pack, qty_base     | DECIMAL       |                             |
| fund_source_id FK      |               |                             |
| unit_price, subtotal   | DECIMAL(18,2) |                             |
| condition              | varchar(16)   | `good`,`damaged`            |

Index: `(drug_id, batch_no, expired_date)`.

Aturan posting penerimaan (ditegakkan `ReceiptRequest` + `ReceiptPoster`): jumlah `qty_base` per `po_item_id` tidak boleh melebihi `purchase_order_items.qty_base − received_base` (validasi per field + guard `lockForUpdate` saat posting), dan `po_item_id` wajib milik `purchase_order_id` header. Item dengan `condition = damaged` diposting ke `stock_lots.state = QUARANTINE` (bukan `AVAILABLE`) sekaligus membuat baris `quarantine_lots` (`reason = damaged`, label `QRN`), sesuai BR-08; `received_base` dan pagu `actual` tetap bertambah karena barang fisik telah diterima.

## 5. Stok & Ledger

### 5.1 `stock_lots` (saldo per lot — kunci PRD BR-01)

| Kolom             | Tipe                    | Keterangan                              |
| :---------------- | :---------------------- | :-------------------------------------- |
| id                | bigint PK               |                                         |
| facility_id FK    |                         |                                         |
| drug_id FK        |                         |                                         |
| batch_no          | varchar(64)             |                                         |
| expired_date      | date                    |                                         |
| fund_source_id FK |                         | sumber dana komposit                    |
| state             | varchar(16)             | `AVAILABLE`/`IN_TRANSIT`/`QUARANTINE`/… |
| qty_on_hand_base  | DECIMAL(18,4) default 0 |                                         |
| unit_cost         | DECIMAL(18,2) nullable  |                                         |
| last_movement_at  | timestamp nullable      |                                         |
| timestamps        |                         |                                         |

Unique: `(facility_id, drug_id, batch_no, expired_date, fund_source_id, state)`.
Cek: `qty_on_hand_base >= 0`.

### 5.2 `stock_ledger` (append-only, immutable)

| Kolom                                  | Tipe                    | Keterangan                           |
| :------------------------------------- | :---------------------- | :----------------------------------- |
| id                                     | bigint PK               |                                      |
| facility_id FK                         |                         |                                      |
| stock_lot_id FK nullable               |                         | null untuk in-transit awal           |
| drug_id FK                             |                         |                                      |
| batch_no, expired_date, fund_source_id | snapshot                | agar tetap terbaca walau lot berubah |
| doc_type                               | varchar(32)             | enum                                 |
| doc_id                                 | bigint                  | id dokumen sumber                    |
| doc_number                             | varchar(50)             | nomor cetak                          |
| qty_in_base                            | DECIMAL(18,4) default 0 |                                      |
| qty_out_base                           | DECIMAL(18,4) default 0 |                                      |
| balance_after_base                     | DECIMAL(18,4)           | saldo berjalan                       |
| reason                                 | text nullable           | wajib untuk opname/override          |
| created_by FK user                     |                         |                                      |
| created_at                             | timestamp               | tanpa updated_at                     |

Index: `(facility_id, drug_id, created_at)`, `(doc_type, doc_id)`.
Larangan: tidak ada `UPDATE`/`DELETE` (trigger DB `BEFORE UPDATE/DELETE` → SIGNAL error).

### 5.3 `stock_in_transit`

`id, distribution_id FK, distribution_item_id FK, from_facility_id, to_facility_id, drug_id, batch_no, expired_date, fund_source_id, qty_base, status varchar(16) (`in_transit`,`received`,`shortage`), issued_at, received_at nullable, days_in_transit (generated), timestamps`.
Index: `(to_facility_id, status)`, `(days_in_transit)` untuk aging >7 hari.

### 5.4 `stock_opnames` & `stock_opname_lines`

Header: `id, facility_id, period date, status, reason_required bool, created_by, approved_by nullable, approved_at, timestamps`.
Line: `id, opname_id FK, stock_lot_id FK, system_qty_base, physical_qty_base, diff_base (generated), reason text NOT NULL, photo_path nullable`.
Cek: `reason <> ''`.

## 6. Permintaan & Distribusi

### 6.1 `stock_requests`

`id, facility_id (peminta), parent_facility_id, request_type varchar(16) (`ROUTINE`,`PROGRAM`), fund_source_id, request_number unique, period date, status, created_by, approved_by nullable, timestamps`.

### 6.2 `stock_request_items`

`id, request_id FK, drug_id FK, qty_requested_base, qty_approved_base nullable, notes`.

### 6.3 `distributions` (SBBK)

| Kolom                                  | Tipe               | Keterangan |
| :------------------------------------- | :----------------- | :--------- |
| id                                     | bigint PK          |            |
| from_facility_id FK, to_facility_id FK |                    |            |
| request_id FK nullable                 |                    |            |
| sbbk_number                            | varchar(50) unique |            |
| fund_source_id FK                      |                    |            |
| status                                 | varchar(16)        | enum       |
| issued_by FK user, issued_at           |                    |            |
| total_value                            | DECIMAL(18,2)      |            |
| timestamps                             |                    |            |

### 6.4 `distribution_items`

`id, distribution_id FK, drug_id FK, batch_no, expired_date, fund_source_id, qty_issued_base, qty_received_base nullable, unit_cost`.

### 6.5 `bast` (Berita Acara Serah Terima)

`id, distribution_id FK unique, bast_number unique, received_by FK user, received_at, signed_file_path nullable, notes, timestamps`.

### 6.6 `bast_discrepancies`

`id, bast_id FK, distribution_item_id FK, qty_short_base, reason varchar(32) (`damaged`,`lost`,`short_shipped`), notes`. Memicu ledger `SHORTAGE`.

## 7. Pemakaian & LPLPO

### 7.1 `usages`

| Kolom             | Tipe                 | Keterangan                                                            |
| :---------------- | :------------------- | :-------------------------------------------------------------------- |
| id                | bigint PK            |                                                                       |
| facility_id FK    |                      |                                                                       |
| stock_lot_id FK   |                      |                                                                       |
| drug_id FK        |                      |                                                                       |
| qty_base          | DECIMAL(18,4)        |                                                                       |
| unit_label        | varchar(50) nullable | poli/UGD/luar gedung (label saja)                                     |
| activity_type     | varchar(32)          | `prescription`,`procedure`,`outreach`,`damaged`,`expired`,`shrinkage` |
| fund_source_id FK |                      |                                                                       |
| used_at date      |                      |                                                                       |
| created_by FK     |                      |                                                                       |
| timestamps        |                      |                                                                       |

Index: `(facility_id, used_at)`, `(drug_id, used_at)`.

### 7.2 `lplpo_reports`

`id, facility_id FK, period_month (date first-of-month), period_type varchar(16) (`MONTHLY`,`QUARTERLY`), status, generated_by, submitted_at nullable, approved_by nullable, timestamps`.
Unique `(facility_id, period_month, period_type)`.

### 7.3 `lplpo_lines`

| Kolom              | Tipe                        | Keterangan             |
| :----------------- | :-------------------------- | :--------------------- |
| id                 | bigint PK                   |                        |
| lplpo_report_id FK |                             |                        |
| drug_id FK         |                             |                        |
| stock_start_base   | DECIMAL(18,4)               |                        |
| received_base      | DECIMAL(18,4)               |                        |
| provision_base     | generated (start+received)  |                        |
| usage_base         | DECIMAL(18,4)               |                        |
| stock_end_base     | generated (provision-usage) |                        |
| stock_optimum_base | DECIMAL(18,4)               | SO = SK+SWK+SWT+SP     |
| requested_base     | DECIMAL(18,4)               | max(0, SO - stock_end) |
| granted_base       | DECIMAL(18,4) nullable      |                        |
| per_fund_json      | json nullable               | kolom 11–16 LPLPO      |
| note               | text nullable               |                        |

### 7.4 `lplpo_sub_units`

`id, lplpo_report_id FK, sub_unit_facility_id FK, snapshot_json json, timestamps`. Menyimpan angka final per Pustu agar konsolidasi tidak berubah retroaktif.

## 8. Perencanaan & Prediksi

### 8.1 `rkos`, `rko_lines`

Header: `id, facility_id, year smallint, source_channel (`VIA_IFK`/`SELF_MANAGED`), status, submitted_at, verified_by nullable, verified_at, rejection_note, timestamps`. Unique `(facility_id, year)`.
Line: `id, rko_id, drug_id, avg_usage_12m, buffer_pct, lead_time_months, stock_end_base, need_base (generated A), justification text nullable`.

### 8.2 `forecast_datasets` (snapshot data latih — wajib audit)

Menyimpan data input apa adanya agar prediksi bisa direproduksi/ diaudit walau data historis berubah.

| Kolom                    | Tipe          | Keterangan                                    |
| :----------------------- | :------------ | :-------------------------------------------- |
| id                       | bigint PK     |                                               |
| facility_id FK           |               |                                               |
| drug_id FK               |               |                                               |
| window_start, window_end | date          | rentang 12 bulan input                        |
| series_json              | json          | array 12 nilai base unit berurutan            |
| min_value, max_value     | DECIMAL(18,4) | hasil normalisasi, dipakai saat denormalisasi |
| source                   | varchar(16)   | `LPLPO`,`LEDGER`,`MIXED`                      |
| data_hash                | char(64)      | SHA-256 series, deteksi data berubah          |
| created_at               | timestamp     |                                               |

Index: `(facility_id, drug_id, window_end)`.

### 8.3 `forecast_models`

| Kolom                           | Tipe                          | Keterangan                            |
| :------------------------------ | :---------------------------- | :------------------------------------ |
| id                              | bigint PK                     |                                       |
| facility_id FK                  |                               |                                       |
| drug_id FK                      |                               |                                       |
| dataset_id FK→forecast_datasets |                               | bukti data latih                      |
| architecture                    | varchar(16)                   | `12-12-1` (fallback `12-13-1`)        |
| activation                      | varchar(16) default `sigmoid` |                                       |
| learning_rate                   | DECIMAL(6,4)                  | default 0.1                           |
| max_epochs                      | smallint                      | default 1000                          |
| target_error                    | DECIMAL(10,6) nullable        | early-stop                            |
| split_ratio                     | DECIMAL(4,2)                  | default 0.70                          |
| random_seed                     | int nullable                  | reproduksibilitas                     |
| weights_json                    | longtext                      | bobot akhir (terenkripsi tidak wajib) |
| mape, smape                     | DECIMAL(6,2) nullable         | evaluasi (%)                          |
| mse                             | DECIMAL(10,6) nullable        |                                       |
| rmse                            | DECIMAL(10,6) nullable        |                                       |
| status                          | varchar(16)                   | `training`,`ready`,`failed`           |
| failure_reason                  | varchar(255) nullable         |                                       |
| model_version                   | int                           | increment per obat                    |
| trained_by                      | bigint nullable FK→users      | job/system = null                     |
| trained_at                      | timestamp nullable            |                                       |
| timestamps                      |                               |                                       |

Unique `(facility_id, drug_id, model_version)`. Index `(facility_id, drug_id, status)`.

### 8.4 `forecast_train_logs` (konvergensi per epoch)

| Kolom                | Tipe                  | Keterangan      |
| :------------------- | :-------------------- | :-------------- |
| id                   | bigint PK             |                 |
| forecast_model_id FK |                       |                 |
| epoch                | smallint              |                 |
| mse                  | DECIMAL(10,6)         | error epoch ini |
| learning_rate        | DECIMAL(6,4) nullable | jika decay      |
| logged_at            | timestamp             |                 |

Unique `(forecast_model_id, epoch)`. Dipakai untuk grafik konvergensi (rujuk GUI jurnal). Simpan tiap 10 epoch atau max 200 baris untuk hemat.

### 8.5 `forecast_runs` (hasil prediksi vs aktual)

| Kolom                | Tipe                   | Keterangan                             |
| :------------------- | :--------------------- | :------------------------------------- |
| id                   | bigint PK              |                                        |
| forecast_model_id FK |                        |                                        |
| facility_id FK       |                        |                                        |
| drug_id FK           |                        |                                        |
| period_month         | date                   | bulan yang diprediksi (first-of-month) |
| run_type             | varchar(16)            | `TEST` (backtest), `LIVE`              |
| predicted_base       | DECIMAL(18,4)          |                                        |
| actual_base          | DECIMAL(18,4) nullable | diisi saat bulan berjalan tutup        |
| error_pct            | DECIMAL(6,2) nullable  | dihitung saat actual terisi            |
| created_at           | timestamp              |                                        |

Unique `(forecast_model_id, period_month, run_type)`. Index `(facility_id, drug_id, period_month)`.

### 8.6 `pustu_draft_needs`

`id, facility_id (Pustu), period_year smallint, drug_id, consumed_base, stock_end_base, visit_count int nullable, morbidity_note varchar(255) nullable, timestamps`.
Index `(facility_id, period_year)`. Unique `(facility_id, period_year, drug_id)`.

> Batas scope (mengikat): tidak ada tabel diagnosis/penyakit, tidak ada tabel tren epidemiologi. Input Pustu tetap 2 field angka (kunjungan + catatan morbiditas) sesuai FR-08.

## 9. Karantina, Retur, Pemusnahan

### 9.1 `quarantine_lots`

`id, stock_lot_id FK unique, facility_id, reason (`expired`,`damaged`), quarantined_at, label_code unique, timestamps`.

### 9.2 `returns`

`id, facility_id, stock_lot_id FK, supplier_id nullable, ttrb_no varchar(50), rma_no nullable, qty_base DECIMAL(18,4), status (`draft`,`approved`,`shipped`,`completed`), approved_by, timestamps`.

### 9.3 `destructions`

`id, facility_id, ba_number unique, method varchar(64), scheduled_at, executed_at nullable, witness_1, witness_2, witness_role, file_path nullable, status, approved_by, timestamps`.
`destruction_items`: `id, destruction_id, stock_lot_id, qty_base`.

## 10. Audit

### 10.1 `audit_logs`

| Kolom                    | Tipe                  | Keterangan                         |
| :----------------------- | :-------------------- | :--------------------------------- |
| id                       | bigint PK             |                                    |
| user_id nullable FK      |                       | null untuk gagal login             |
| facility_id nullable     |                       |                                    |
| event_group              | varchar(32)           | enum                               |
| event                    | varchar(64)           | `login.failed`, `po.approved`, dst |
| subject_type, subject_id | nullable morph        |                                    |
| doc_ref                  | varchar(100) nullable | nomor dokumen                      |
| before_json, after_json  | json nullable         | null untuk AUTH                    |
| ip_address               | varchar(45)           | IPv6-ready                         |
| user_agent               | varchar(255)          |                                    |
| created_at               | timestamp             |                                    |

Index: `(user_id, created_at)`, `(event_group, created_at)`, `(subject_type, subject_id)`.
Retensi 5 tahun (job arsip, bukan delete).

### 10.2 `document_sequences`

`id, facility_id, doc_type, year smallint, last_number int, timestamps`. Unique `(facility_id, doc_type, year)`. Untuk nomor dokumen unik berurutan.

Format nomor: `<TIPE>-<KODE_FASILITAS>-<urut 4 digit>/<tahun>` (contoh `SBBK-PKM01-0001/2026`). Kode fasilitas disertakan agar nomor tetap unik global saat beberapa fasilitas membuat jenis dokumen yang sama pada tahun yang sama; urutan tetap per fasilitas.

## 11. Relasi Inti (ringkas)

```
facilities 1─* users
facilities 1─* budgets *─1 fund_sources
drugs 1─* drug_packagings
drugs 1─* drug_prices *─1 fund_sources
purchase_orders 1─* purchase_order_items
purchase_orders 1─* receipts 1─* receipt_items → stock_lots
stock_lots 1─* stock_ledger
distributions 1─* distribution_items → stock_in_transit
distributions 1─1 bast 1─* bast_discrepancies
lplpo_reports 1─* lplpo_lines / lplpo_sub_units
rkos 1─* rko_lines
forecast_datasets 1─* forecast_models 1─* forecast_train_logs
forecast_models 1─* forecast_runs
facilities 1─* forecast_datasets / forecast_models
```

## 12. Aturan Integritas Wajib (DB-level)

1. `stock_ledger` immutable: trigger `BEFORE UPDATE`/`BEFORE DELETE` → `SIGNAL SQLSTATE '45000'`.
2. `qty_on_hand_base >= 0` pada `stock_lots` (kecuali state `IN_TRANSIT`).
3. SoD: `purchase_orders.created_by <> approved_by`; `stock_opnames.created_by <> approved_by`.
4. `fund_source_id` wajib konsisten antara lot, ledger, dan dokumen sumber (cek aplikasi + trigger opsional).
5. `distribution_items.qty_received_base <= qty_issued_base`.
6. Nomor dokumen unik per `(facility_id, doc_type, year)` via `document_sequences` transaksional.
7. `expired_date` tidak boleh di masa lalu saat `receipt_items` diposting (kecuali retur/lot lama).
8. Semua FK `ON UPDATE CASCADE ON DELETE RESTRICT`.
9. `forecast_models.dataset_id` NOT NULL dan `forecast_datasets.series_json` wajib 12 angka (dicek aplikasi) — prediksi tanpa snapshot data ditolak.
10. `forecast_models` untuk `(facility_id, drug_id)` hanya boleh satu berstatus `ready`; versi lama tetap disimpan (bukan dihapus) untuk audit.
11. ANN dilarang dibuat bila histori < 12 bulan — dicek di service sebelum insert (FR-08).

Status implementasi (2026-11-30): butir 1, 2, 4, 5 sudah diimplementasikan sebagai trigger/CHECK migration untuk MySQL (`2026_11_30_153200_add_integrity_constraints`); butir 3, 7, 9, 10, 11 ditegakkan di layer aplikasi. Catatan: FK pengecualian — baris anak dari dokumen header (mis. `*_items` milik `purchase_orders`/`receipts`/`distributions`) memakai `ON DELETE CASCADE` agar void dokumen draft tidak meninggalkan baris yatim; tabel transaksi lain tetap `RESTRICT`. Catatan ledger distribusi: BAST menulis `DISTRIBUTION_IN` sebesar qty SBBK (bukan qty diterima) lalu `SHORTAGE` sebesar selisih, sehingga `balance_after_base` terakhir sama dengan qty fisik diterima dan selisih tetap tercatat tanpa menghapus baris.

## 13. Catatan Verifikasi

- Skema ini belum memuat tabel integrasi eksternal (e-Monev, e-Katalog, SIPNAP) — sesuai PRD §1.2 poin 1 (Fase 2).
- Tabel `pustu_draft_needs` sengaja minimal (angka + 2 field morbiditas), tanpa tabel penyakit/diagnosis (anti scope-creep FR-08/09).
- Prediksi memakai 5 tabel: `forecast_datasets` (snapshot data latih, wajib untuk audit/reproduksi), `forecast_models` (bobot + hyperparameter + metrik), `forecast_train_logs` (konvergensi per epoch untuk grafik), `forecast_runs` (prediksi vs aktual), `pustu_draft_needs` (usulan angka Pustu).
- Tidak ada tabel depo internal (UGD/rawat jalan) — pemakaian dicatat agregat (FR-19).
- Karantina memindahkan `stock_lots.state` menjadi `QUARANTINE` tanpa mengubah qty (ledger hanya mencatat keluar saat retur `RETURN_OUT` atau pemusnahan `DESTRUCTION`); label `QRN` unik per fasilitas. Pemusnahan hanya boleh dari lot `QUARANTINE`.
- Seeder master obat memakai ±42 item Fornas FPKTP dengan `kfa_*_code` NULL: kode KFA riil hanya tersedia via KFA Browser ber-autentikasi, diisi saat integrasi SATUSEHAT (Fase 2). Harga & nomor izin PBF bersifat fiktif sampai verifikasi Dinkes (ROADMAP §4).
