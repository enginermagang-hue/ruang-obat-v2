# Database Schema — Ruang Obat

Versi: 1.5 (2026-12-03) | Rujukan: `PRD.md` v1.6, `Tech-Stack.md` v1.4 | Status: Acuan (v1.5)
Menggantikan: v1.4 (2026-12-01)

> **Catatan implementasi:** dokumen ini adalah acuan resmi, tetapi kode & migrasi masih setara v1.4.
> Gap v1.5 yang belum diimplementasikan didaftar di `ROADMAP.md` §3a. Bila kode bertentangan dengan
> dokumen ini, dokumen menang — atau perbarui dokumen lebih dulu, baru kode.

> Konvensi mengikat. Semua mutasi stok = append-only ledger. Uang & kuantitas pakai `DECIMAL`, bukan
> float.

## Changelog v1.4 -> v1.5

1. Semua kolom turunan ditegaskan sebagai kolom biasa (bukan generated column). Kata `generated`
   dihapus dari seluruh dokumen.
2. `stock_ledger.balance_after_base` didefinisikan per `stock_lot_id`, baris in-transit NULL tidak
   punya saldo.
3. Nomor dokumen diubah dari unique global menjadi unique per fasilitas + tipe + tahun.
4. `drugs.min_stock_base` dihapus, diganti tabel `facility_drug_settings` (min/max stok per
   fasilitas).
5. `stock_in_transit.status` dijadikan proyeksi dari `distribution_items`, bukan input manual.
6. `rkos` ditambah `version`, unique menjadi `(facility_id, year, version)` agar bisa revisi.
7. `lplpo_lines.stock_start_base` dikunci ke `stock_end_base` periode sebelumnya.
8. `purchase_orders.status` ditambah `rejected` + `rejection_note`.
9. `receipts` ditambah mekanisme void (`voided_at`, `voided_by`, `void_reason`, status `voided`) +
   ledger `RECEIPT_VOID`.
10. `distributions` yang dibatalkan setelah `issued` wajib ledger pembalik `DISTRIBUTION_VOID`.
11. `returns` dipecah jadi header + `return_items` agar bisa multi-lot.
12. `destructions.status` didefinisikan: `draft`, `approved`, `scheduled`, `executed`, `cancelled`.
13. `drug_packagings.qty_in_base` didefinisikan sebagai absolut base unit.
14. `drug_prices` ditambah aturan anti-overlap periode.
15. RBAC per fasilitas dipindah dari `model_has_roles.facility_scope` ke tabel baru
    `facility_user_roles`.
16. `budgets.committed` dan `actual` didefinisikan pemicu update-nya dalam transaksi yang sama.
17. Ditambah unique `stock_opnames (facility_id, period)` dan index untuk semua tabel lines.
18. Aturan `facility_id` dan `created_by` diperjelas: wajib di header, lines mewarisi via join.
19. `forecast_train_logs` disamakan: 100 baris untuk 1000 epoch. Rumus `forecast_runs.error_pct`
    didefinisikan.
20. `quarantine_lots.label_code`, `returns.ttrb_no`, `destructions.ba_number` diubah jadi unique per
    fasilitas.

---

## 1. Konvensi

- Engine `InnoDB`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`.
- **Target DB production = MySQL 8 / MariaDB 10.6+. Development & test = SQLite** (keputusan
  2026-11-30). Konsekuensi mengikat: migrasi dan query wajib portabel — jangan pakai `ENUM` MySQL,
  generated column, `SIGNAL SQLSTATE`, atau sintaks `ALTER` khusus MySQL tanpa guard
  `DB::getDriverName()`. Trigger immutable ledger (`BEFORE UPDATE/DELETE`) hanya dibuat untuk driver
  MySQL; di SQLite dijaga di layer aplikasi + test. Verifikasi akhir constraint wajib dijalankan di
  MySQL sebelum rilis.
- PK `BIGINT UNSIGNED AUTO_INCREMENT`. FK wajib index.
- Timestamp `created_at`, `updated_at`; soft delete (`deleted_at`) **hanya** untuk tabel master.
- Tabel transaksi dan ledger **tidak** boleh soft delete / update / delete baris. Koreksi dilakukan
  via baris void / pembalik, bukan edit.
- Kuantitas stok: `DECIMAL(18,4)` dalam base unit. Harga: `DECIMAL(18,2)`. Rasio konversi:
  `DECIMAL(12,4)`.
- **Aturan `facility_id` dan `created_by` (v1.5):**
    - Header transaksi WAJIB punya `facility_id` dan `created_by`.
    - Lines TIDAK WAJIB punya keduanya, `facility_id` didapat via join ke header.
    - Pengecualian eksplisit: `distributions.facility_id = from_facility_id`, `bast.facility_id`
      diambil dari `distributions.from_facility_id`, `stock_lots` tidak punya `created_by` karena
      turunan dari ledger.
- Enum disimpan sebagai `VARCHAR(32)` + validasi aplikasi (hindari `ALTER` enum panjang).
- **Kolom turunan (v1.5):** semua kolom turunan disimpan sebagai **kolom biasa** (bukan generated
  column) karena SQLite tidak mendukungnya; dihitung di service saat menulis dan diverifikasi test.
  Daftar kolom turunan: `stock_in_transit.days_in_transit`, `stock_opname_lines.diff_base`,
  `lplpo_lines.provision_base`, `lplpo_lines.stock_end_base`, `rko_lines.need_base`. Dilarang
  menulis `GENERATED ALWAYS` di migrasi manapun.
- CHECK constraint DB-level (`budgets`, `purchase_order_items`, `stock_lots`, `distribution_items`,
  `stock_opname_lines`) dan trigger immutable `stock_ledger` hanya dibuat untuk MySQL/MariaDB pada
  migrasi `2026_11_30_153200_add_integrity_constraints`; di SQLite ditegakkan di layer aplikasi +
  test.
- Nama tabel snake_case plural.
- Semua FK `ON UPDATE CASCADE ON DELETE RESTRICT`, KECUALI baris anak dari dokumen header (`*_items`
  milik `purchase_orders` / `receipts` / `distributions` / `rkos` / `stock_opnames` / `returns` /
  `destructions`) memakai `ON DELETE CASCADE` agar void dokumen draft tidak meninggalkan baris
  yatim.

## 2. Enum Referensi

**Aturan penamaan:** semua nama kolom dan nilai enum berbahasa Inggris. Kode institusi Indonesia
(`DINKES`, `PKM`, dst) dipertahankan karena merupakan identitas resmi/Satker. Istilah Indonesia
hanya muncul di label tampilan (§2.1).

- `facilities.type`: `DINKES`, `RS`, `PKM`, `PUSTU`, `PUSKEL`, `POLINDES`, `POSYANDU`
- `fund_sources.owner_type`: `DINKES`, `RS`, `PKM`
- `fund_sources.tipe_penyaluran`: `VIA_IFK`, `SELF_MANAGED`
- `purchase_orders.status`: `draft`, `submitted`, `approved`, `rejected`, `partial`, `closed`,
  `cancelled`
- `purchase_orders.source_channel`: `VIA_IFK`, `SELF_MANAGED`
- `stock_requests.status`: `draft`, `submitted`, `approved`, `rejected`, `shipped`, `received`
- `stock_requests.request_type`: `ROUTINE`, `PROGRAM`
- `distributions.status`: `draft`, `issued`, `in_transit`, `partially_received`, `received`,
  `cancelled`
- `rkos.status`: `draft`, `submitted`, `verified`, `rejected`, `sent`
- `opnames.status`: `draft`, `pending`, `approved`, `rejected`
- `stock_ledger.doc_type`: `RECEIPT`, `RECEIPT_VOID`, `DISTRIBUTION_OUT`, `DISTRIBUTION_IN`,
  `DISTRIBUTION_VOID`, `USAGE`, `USAGE_VOID`, `OPNAME_ADJ`, `RETURN_OUT`, `RETURN_IN`,
  `DESTRUCTION`, `TRANSIT_OUT`, `TRANSIT_IN`, `SHORTAGE`
- `stock_lots.state`: `AVAILABLE`, `IN_TRANSIT`, `QUARANTINE`, `DESTROYED`, `RETURNED`
- `usages.activity_type`: `prescription`, `procedure`, `outreach`, `damaged`, `expired`, `shrinkage`
- `bast_discrepancies.reason`: `damaged`, `lost`, `short_shipped`
- `receipt_items.condition`: `good`, `damaged`
- `receipts.status`: `draft`, `posted`, `voided`
- `returns.status`: `draft`, `approved`, `shipped`, `completed`
- `destructions.status`: `draft`, `approved`, `scheduled`, `executed`, `cancelled`
- `lplpo_reports.period_type`: `MONTHLY`, `QUARTERLY`
- `users.risk_role`: `SENSITIVE`, `OPERATOR` (menentukan wajib/opsional 2FA)
- `audit_logs.event_group`: `AUTH`, `PO`, `RECEIPT`, `DISTRIBUTION`, `BAST`, `USAGE`, `OPNAME`,
  `RETURN`, `DESTRUCTION`, `MASTER`

### 2.1 Display Label Mapping (UI & cetak)

Nilai enum tetap Inggris di DB; label Indonesia dipakai di UI, PDF, dan cetak dokumen.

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
| purchase_orders.status       | `rejected`      | Ditolak                 |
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
| destructions.status          | `scheduled`     | Dijadwalkan             |
| destructions.status          | `executed`      | Sudah Dimusnahkan       |

Implementasi: satu file `lang/id/enums.php` + helper `enum_label()`, agar tidak ada string Indonesia
yang di-hardcode di Blade.

## 3. Master & Identitas

### 3.1 `facilities`

| Kolom          | Tipe                             | Keterangan                    |
| :------------- | :------------------------------- | :---------------------------- |
| id             | bigint PK                        |                               |
| code           | varchar(32) unique               | kode fasilitas/Satker         |
| name           | varchar(150)                     |                               |
| type           | varchar(32)                      | lihat enum                    |
| parent_id      | bigint nullable FK -> facilities | root = NULL (Dinkes)          |
| is_blud        | boolean default false            | menentukan jalur SELF_MANAGED |
| emonev_account | varchar(100) nullable            | akun e-Monev                  |
| address, phone | varchar nullable                 |                               |
| is_active      | boolean default true             |                               |
| timestamps     |                                  |                               |

Index: `(parent_id)`, `(type, is_active)`.

### 3.2 `users` — Laravel default + Fortify (jangan susun ulang)

**Keputusan:** pertahankan migrasi bawaan `create_users_table`; semua kebutuhan aplikasi ditambah
lewat migrasi terpisah (`add_profile_fields_to_users_table`). Jangan edit file migrasi bawaan
Laravel.

Kolom bawaan (tidak berubah):
`id, name, email (unique), email_verified_at, password, remember_token, timestamps`.

Kolom Fortify (ditambah oleh Fortify, disimpan di `users`):

| Kolom                     | Tipe                           | Keterangan                    |
| :------------------------ | :----------------------------- | :---------------------------- |
| two_factor_secret         | text nullable (encrypted)      | TOTP secret, cast `encrypted` |
| two_factor_recovery_codes | text nullable (encrypted JSON) | hashed sekali pakai           |
| two_factor_confirmed_at   | timestamp nullable             | 2FA aktif                     |

Kolom aplikasi (migrasi terpisah):

| Kolom                        | Tipe                             | Keterangan                              |
| :--------------------------- | :------------------------------- | :-------------------------------------- |
| facility_id                  | bigint FK -> facilities          | isolasi RBAC (index), fasilitas utama   |
| google_id                    | varchar(64) nullable unique      | Socialite                               |
| is_whitelisted               | boolean default false            | FR-01                                   |
| status                       | varchar(16) default `pending`    | `pending`, `active`, `suspended`        |
| risk_role                    | varchar(16) default `OPERATOR`   | `SENSITIVE` / `OPERATOR` -> penentu 2FA |
| last_login_at, last_login_ip | timestamp / varchar(45) nullable | audit auth                              |
| phone                        | varchar(32) nullable             | profil kontak                           |
| job_title                    | varchar(120) nullable            | jabatan                                 |
| avatar_path                  | varchar nullable                 | foto profil privat                      |
| preferences                  | json nullable                    | preferensi halaman pengaturan           |
| deleted_at                   | timestamp nullable               | soft delete, jejak audit tetap          |

Perubahan pada kolom bawaan:

- `password` -> **tetap NOT NULL** (keputusan 2026-11-30). Login utama Google OAuth; akun
  break-glass wajib punya hash (bcrypt/argon2). Tidak dijadikan nullable agar skema dev (SQLite) dan
  production (MySQL) identik.
- `remember_token` -> biarkan (dipakai session "remember me").

Catatan:

- `two_factor_required` **tidak** disimpan sebagai kolom; diturunkan dari `risk_role` di Policy agar
  tidak ada data ganda.
- Tabel `two_factor_recovery_codes` terpisah **tidak dibuat** (dipakai Fortify JSON column).
- Registrasi Google yang belum whitelist tetap `status = pending` dan tidak bisa login sampai
  diaktifkan admin.
- Wajib pakai `laravel/fortify` + `laravel/socialite` (lihat `Tech-Stack.md` §2).

### 3.3 `sessions` (bawaan Laravel)

`id (varchar PK), user_id nullable index, ip_address, user_agent, payload longtext, last_activity int`.
Tidak diubah. Untuk API stateless, token disimpan di `personal_access_tokens` (Sanctum, bawaan).

### 3.3a `notifications` (bawaan Laravel, kanal `database`)

Tabel notifikasi Laravel untuk kanal `database`, dipasangkan dengan kanal broadcast Reverb agar
riwayat tetap ada saat socket putus / pengguna offline.

| Kolom      | Tipe                         | Keterangan              |
| :--------- | :--------------------------- | :---------------------- |
| id         | uuid PK                      |                         |
| type       | varchar                      | kelas notifikasi        |
| notifiable | morph (`notifiable_type/id`) | penerima (mis. `users`) |
| data       | text (JSON)                  | payload notifikasi      |
| read_at    | timestamp nullable           | null = belum dibaca     |
| timestamps |                              |                         |

Index: morph `(notifiable_type, notifiable_id)`.

### 3.4 RBAC (Spatie + Per Fasilitas)

`roles`, `permissions`, `model_has_roles`, `role_has_permissions`, `model_has_permissions` (bawaan
package). **Jangan tambah kolom ke tabel Spatie.**

**Perbaikan v1.5 — tabel baru `facility_user_roles`:**

`id, user_id FK -> users, role_id FK -> roles, facility_id FK -> facilities, timestamps` Unique
`(user_id, role_id, facility_id)`. Index `(facility_id, role_id)`, `(user_id, facility_id)`.

Alasan: PK bawaan Spatie `(role_id, model_type, model_id)` tidak bisa menampung user yang sama
dengan role yang sama di dua fasilitas. `facility_user_roles` menyelesaikan itu tanpa merusak
package. `model_has_roles` tetap dipakai hanya untuk role global, jika ada.

### 3.5 `fund_sources`

| Kolom           | Tipe               | Keterangan                   |
| :-------------- | :----------------- | :--------------------------- |
| id              | bigint PK          |                              |
| code            | varchar(32) unique | `APBD_I`, `DAK`, `BLUD`, dst |
| name            | varchar(100)       |                              |
| tipe_penyaluran | varchar(16)        | `VIA_IFK` / `SELF_MANAGED`   |
| owner_type      | varchar(16)        | `DINKES`, `RS`, `PKM`        |
| is_active       | boolean            |                              |
| timestamps      |                    |                              |

### 3.6 `budgets`

`id, year smallint, fund_source_id FK, facility_id FK, pagu DECIMAL(18,2), committed DECIMAL(18,2) default 0, actual DECIMAL(18,2) default 0, timestamps`.
Unique `(year, fund_source_id, facility_id)`. Cek `committed >= 0 AND actual >= 0`,
`committed <= pagu` (cek aplikasi + CHECK MySQL).

**Perbaikan v1.5 — aturan update (wajib dalam transaksi yang sama):**

- `committed` bertambah saat PO `approved`.
- `committed` berkurang saat PO `cancelled` atau `rejected` setelah approve, atau saat receipt masuk
  (pindah dari committed ke actual).
- `actual` bertambah saat receipt `posted`.
- `actual` berkurang saat receipt `voided`.
- Jangan update budget dari controller lain. Satu service `BudgetService` menjadi satu-satunya
  penulis `committed` dan `actual`.

### 3.7 `suppliers`

`id, name, pbf_license_no, cdob_cert_no, address, phone, email, is_active, timestamps, deleted_at`.
Index `(is_active)`.

### 3.8 `drugs`

| Kolom                                           | Tipe                  | Keterangan                                     |
| :---------------------------------------------- | :-------------------- | :--------------------------------------------- |
| id                                              | bigint PK             |                                                |
| kfa_bza_code                                    | varchar(8) nullable   | 91xxxxxx                                       |
| kfa_pov_code                                    | varchar(8) nullable   | 92xxxxxx (perencanaan)                         |
| kfa_poa_code                                    | varchar(8) nullable   | 93xxxxxx                                       |
| kfa_poak_code                                   | varchar(8) nullable   | 94xxxxxx (kemasan)                             |
| generic_name                                    | varchar(200)          |                                                |
| brand_name                                      | varchar(200) nullable |                                                |
| strength, dosage_form, ucum_unit                | varchar               |                                                |
| category                                        | varchar(100)          | farmakologi/program                            |
| abc_class, ven_class                            | varchar(1) nullable   | A/B/C, V/E/N                                   |
| is_lasa, is_high_alert, is_narcotic, is_vaccine | boolean default false |                                                |
| near_ed_months                                  | smallint default 6    | default global, bisa di-override per fasilitas |
| is_active                                       | boolean               |                                                |
| timestamps + deleted_at                         |                       |                                                |

Index: `(generic_name)`, `(kfa_poak_code)`, `(is_active)`.

**Perbaikan v1.5:** `min_stock_base` DIHAPUS dari `drugs`. Stok minimum adalah per fasilitas, lihat
§3.8a.

### 3.8a `facility_drug_settings` (BARU v1.5)

`id, facility_id FK -> facilities, drug_id FK -> drugs, min_stock_base DECIMAL(18,4) default 0, max_stock_base DECIMAL(18,4) nullable, near_ed_months smallint nullable, is_active boolean default true, timestamps`
Unique `(facility_id, drug_id)`. Index `(facility_id, is_active)`.

Aturan: jika ada baris di sini, pakai `near_ed_months` ini. Jika tidak ada, pakai
`drugs.near_ed_months`. Jika tidak ada baris, `min_stock_base` dianggap 0.

### 3.9 `drug_packagings` (konversi per-SKU)

| Kolom               | Tipe                                  | Keterangan                              |
| :------------------ | :------------------------------------ | :-------------------------------------- |
| id                  | bigint PK                             |                                         |
| drug_id FK          |                                       |                                         |
| level               | smallint                              | 1=dus, 2=box, 3=strip, 4=tablet         |
| unit_name           | varchar(50)                           |                                         |
| qty_in_base         | DECIMAL(12,4)                         | total base unit pada level ini, ABSOLUT |
| parent_id           | bigint nullable FK -> drug_packagings | hierarki tampilan saja                  |
| is_default_purchase | boolean                               | level untuk PO                          |

Unique `(drug_id, level, unit_name)`.

**Perbaikan v1.5 — definisi `qty_in_base`:** nilai ABSOLUT terhadap base unit, bukan relatif ke
parent. Contoh: tablet = 1, strip = 10, box = 100, dus = 1000. `parent_id` hanya untuk hierarki
tampilan, bukan untuk perhitungan. Semua konversi memakai `qty_in_base` langsung:
`qty_base = qty_pack * qty_in_base`.

### 3.10 `drug_prices`

`id, drug_id FK, fund_source_id FK, price DECIMAL(18,2), valid_from date, valid_to date nullable, timestamps`.
Index `(drug_id, fund_source_id, valid_from)`. Unique `(drug_id, fund_source_id, valid_from)`. CHECK
`valid_to IS NULL OR valid_to > valid_from`.

**Perbaikan v1.5:** tidak boleh ada dua periode yang tumpang tindih untuk `drug_id + fund_source_id`
yang sama. Validasi overlap di service sebelum insert:
`(valid_from <= existing.valid_to OR existing.valid_to IS NULL) AND (valid_to IS NULL OR valid_to >= existing.valid_from)`
ditolak.

## 4. Pengadaan

### 4.1 `purchase_orders`

| Kolom                                        | Tipe                  | Keterangan                                                                     |
| :------------------------------------------- | :-------------------- | :----------------------------------------------------------------------------- |
| id                                           | bigint PK             |                                                                                |
| facility_id FK                               |                       | IFK atau RS/PKM (SELF_MANAGED)                                                 |
| fund_source_id FK                            |                       |                                                                                |
| po_number                                    | varchar(50)           | nomor dari `document_sequences`                                                |
| external_sp_no                               | varchar(100) nullable | Surat Pesanan e-Katalog                                                        |
| dpa_ref                                      | varchar(100) nullable |                                                                                |
| supplier_id FK                               |                       |                                                                                |
| rko_id nullable FK -> rkos                   |                       |                                                                                |
| source_channel                               | varchar(16)           | `VIA_IFK` / `SELF_MANAGED`                                                     |
| status                                       | varchar(16)           | `draft`, `submitted`, `approved`, `rejected`, `partial`, `closed`, `cancelled` |
| total_amount                                 | DECIMAL(18,2)         |                                                                                |
| created_by, approved_by nullable FK -> users |                       | SoD: `created_by <> approved_by`                                               |
| approved_at                                  | timestamp nullable    |                                                                                |
| rejection_note                               | text nullable         | wajib saat `rejected`                                                          |
| notes                                        | text nullable         |                                                                                |
| timestamps                                   |                       |                                                                                |

Unique `(facility_id, po_number)`. Index: `(facility_id, status)`, `(fund_source_id)`.

SoD: jika fasilitas hanya punya satu orang berwenang, verifikator harus dari fasilitas induk, dan
dicatat di `approved_by`. Dokumen tidak boleh buntu karena SoD.

### 4.2 `purchase_order_items`

`id, purchase_order_id FK, drug_id FK, packaging_id FK, qty_pack DECIMAL(18,4), qty_base DECIMAL(18,4), unit_price DECIMAL(18,2), subtotal DECIMAL(18,2), received_base DECIMAL(18,4) default 0`.
Cek `qty_base >= 0 AND received_base <= qty_base`. Index `(purchase_order_id, drug_id)`,
`(drug_id)`.

### 4.3 `receipts`

`id, facility_id FK, purchase_order_id FK nullable, receipt_number, supplier_id FK, invoice_no, received_at date, status varchar(16) (draft, posted, voided), total_amount, created_by, verified_by nullable, verified_at nullable, voided_at nullable, voided_by nullable FK -> users, void_reason text nullable, timestamps`.

Unique `(facility_id, receipt_number)`. Index `(facility_id, status)`, `(purchase_order_id)`.

Aturan:

- Draft hanya boleh dihapus oleh `created_by` (policy + permission `receipt.delete`); status
  `posted` permanen, tidak boleh dihapus.
- **Void (BARU v1.5):** receipt `posted` yang salah tidak dihapus. Set `status = voided`, isi
  `voided_at`, `voided_by`, `void_reason` (wajib), tulis ledger `RECEIPT_VOID` sebesar `qty_base`
  tiap item, kembalikan `purchase_order_items.received_base`, kembalikan `budgets.actual`. Baris
  receipt lama tetap ada untuk audit.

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
| condition              | varchar(16)   | `good`, `damaged`           |

Index: `(receipt_id, drug_id)`, `(po_item_id)`, `(drug_id, batch_no, expired_date)`.

Aturan posting penerimaan (ditegakkan `ReceiptRequest` + `ReceiptPoster`): jumlah `qty_base` per
`po_item_id` tidak boleh melebihi `purchase_order_items.qty_base - received_base` (validasi per
field + guard `lockForUpdate` saat posting), dan `po_item_id` wajib milik `purchase_order_id`
header. Item dengan `condition = damaged` diposting ke `stock_lots.state = QUARANTINE` (bukan
`AVAILABLE`) sekaligus membuat baris `quarantine_lots` (`reason = damaged`, label `QRN`), sesuai
BR-08; `received_base` dan pagu `actual` tetap bertambah karena barang fisik telah diterima.

## 5. Stok & Ledger

### 5.1 `stock_lots` (saldo per lot — kunci PRD BR-01)

| Kolom             | Tipe                    | Keterangan                                    |
| :---------------- | :---------------------- | :-------------------------------------------- |
| id                | bigint PK               |                                               |
| facility_id FK    |                         |                                               |
| drug_id FK        |                         |                                               |
| batch_no          | varchar(64)             |                                               |
| expired_date      | date                    |                                               |
| fund_source_id FK |                         | sumber dana komposit                          |
| state             | varchar(16)             | `AVAILABLE` / `IN_TRANSIT` / `QUARANTINE` / … |
| qty_on_hand_base  | DECIMAL(18,4) default 0 |                                               |
| unit_cost         | DECIMAL(18,2) nullable  |                                               |
| last_movement_at  | timestamp nullable      |                                               |
| timestamps        |                         |                                               |

Unique: `(facility_id, drug_id, batch_no, expired_date, fund_source_id, state)`. Cek:
`qty_on_hand_base >= 0` (kecuali state `IN_TRANSIT` saat transit awal).

Catatan v1.5: karena `state` masuk unique key, batch yang sama yang sebagian dikarantina akan jadi
dua baris lot. Itu disengaja. Saat karantina selesai, service wajib menggabungkan kembali ke lot
`AVAILABLE` yang sama (jika ada) atau mengubah state baris, bukan membuat lot ketiga.

### 5.2 `stock_ledger` (append-only, immutable)

| Kolom                                  | Tipe                    | Keterangan                                            |
| :------------------------------------- | :---------------------- | :---------------------------------------------------- |
| id                                     | bigint PK               |                                                       |
| facility_id FK                         |                         |                                                       |
| stock_lot_id FK nullable               |                         | null untuk in-transit awal                            |
| drug_id FK                             |                         |                                                       |
| batch_no, expired_date, fund_source_id | snapshot                | agar tetap terbaca walau lot berubah                  |
| doc_type                               | varchar(32)             | enum, termasuk `RECEIPT_VOID`, `DISTRIBUTION_VOID`    |
| doc_id                                 | bigint                  | id dokumen sumber                                     |
| doc_number                             | varchar(50)             | nomor cetak                                           |
| qty_in_base                            | DECIMAL(18,4) default 0 |                                                       |
| qty_out_base                           | DECIMAL(18,4) default 0 |                                                       |
| balance_after_base                     | DECIMAL(18,4) nullable  | saldo berjalan PER LOT, NULL jika `stock_lot_id` NULL |
| reason                                 | text nullable           | wajib untuk opname/override                           |
| created_by FK user                     |                         |                                                       |
| created_at                             | timestamp               | tanpa updated_at                                      |

Index: `(facility_id, drug_id, created_at)`, `(doc_type, doc_id)`, `(stock_lot_id, created_at, id)`.
Larangan: tidak ada `UPDATE` / `DELETE` (trigger DB `BEFORE UPDATE/DELETE` -> SIGNAL error di MySQL,
guard aplikasi di SQLite).

**Perbaikan v1.5 — aturan tulis:**

- Satu baris hanya boleh `qty_in_base > 0` ATAU `qty_out_base > 0`, tidak boleh dua-duanya > 0.
- Tulis dengan `lockForUpdate` pada `stock_lots`: baca saldo terakhir lot, lalu
  `balance_after_base = saldo_sebelumnya + qty_in_base - qty_out_base`.
- Jika `stock_lot_id` NULL (in-transit awal), `balance_after_base` = NULL, jangan dipakai untuk
  rekonsiliasi.

### 5.3 `stock_in_transit`

`id, distribution_id FK, distribution_item_id FK, from_facility_id, to_facility_id, drug_id, batch_no, expired_date, fund_source_id, qty_base, issued_at, received_at nullable, days_in_transit DECIMAL, timestamps`.

Index: `(to_facility_id, status)`, `(days_in_transit)` untuk aging >7 hari.

**Perbaikan v1.5:** `days_in_transit` adalah kolom biasa, dihitung service:
`days_in_transit = DATEDIFF(COALESCE(received_at, NOW()), issued_at)`. Status transit TIDAK disimpan
di sini. Status diturunkan dari `distribution_items.qty_received_base` (lihat §6.3).
`stock_in_transit` adalah proyeksi, bukan sumber kebenaran.

### 5.4 `stock_opnames` & `stock_opname_lines`

Header:
`id, facility_id, period date, status, reason_required bool, created_by, approved_by nullable, approved_at, timestamps`.
Unique `(facility_id, period)`. Index `(facility_id, status)`.

Line:
`id, opname_id FK, stock_lot_id FK, system_qty_base, physical_qty_base, diff_base DECIMAL (kolom biasa), reason text NOT NULL, photo_path nullable`.
Index `(opname_id, stock_lot_id)`. Cek: `reason <> ''`.

Aturan: `diff_base = physical_qty_base - system_qty_base`, dihitung service. Jika `diff_base != 0`,
`reason` wajib. Approval menulis ledger `OPNAME_ADJ`.

## 6. Permintaan & Distribusi

### 6.1 `stock_requests`

`id, facility_id (peminta), parent_facility_id, request_type varchar(16) (ROUTINE, PROGRAM), fund_source_id, request_number, period date, status, created_by, approved_by nullable, timestamps`.
Unique `(facility_id, request_number)`. Index `(facility_id, status)`,
`(parent_facility_id, status)`.

### 6.2 `stock_request_items`

`id, request_id FK, drug_id FK, qty_requested_base, qty_approved_base nullable, notes`. Index
`(request_id, drug_id)`.

### 6.3 `distributions` (SBBK)

| Kolom                                  | Tipe          | Keterangan                              |
| :------------------------------------- | :------------ | :-------------------------------------- |
| id                                     | bigint PK     |                                         |
| facility_id FK                         |               | = `from_facility_id`, untuk filter RBAC |
| from_facility_id FK, to_facility_id FK |               |                                         |
| request_id FK nullable                 |               |                                         |
| sbbk_number                            | varchar(50)   |                                         |
| fund_source_id FK                      |               |                                         |
| status                                 | varchar(16)   | enum, DITURUNKAN dari items             |
| issued_by FK user, issued_at           |               |                                         |
| created_by FK user                     |               | pembuat dokumen                         |
| total_value                            | DECIMAL(18,2) | sum dari items, dihitung service        |
| timestamps                             |               |                                         |

Unique `(from_facility_id, sbbk_number)`. Index `(from_facility_id, status)`,
`(to_facility_id, status)`.

**Perbaikan v1.5 — status diturunkan:**

- Semua `qty_received_base` NULL = `in_transit`
- Sebagian terisi = `partially_received`
- Semua terisi = `received`
- Jangan update `status` manual dari controller lain. Satu service `DistributionService` yang
  menurunkannya.

**Pembatalan (BARU v1.5):** distribusi `draft` boleh `cancelled` tanpa ledger. Distribusi `issued`
yang dibatalkan wajib tulis ledger `DISTRIBUTION_VOID` dan kembalikan qty ke lot asal. Jika sudah
diterima sebagian, hanya sisa yang belum diterima yang boleh dibatalkan.

### 6.4 `distribution_items`

`id, distribution_id FK, drug_id FK, batch_no, expired_date, fund_source_id, qty_issued_base, qty_received_base nullable, unit_cost`.
Index `(distribution_id, drug_id)`. Cek `qty_received_base <= qty_issued_base` (saat terisi).

### 6.5 `bast` (Berita Acara Serah Terima)

`id, distribution_id FK unique, facility_id FK, bast_number, received_by FK user, received_at, signed_file_path nullable, notes, created_by FK user, timestamps`.
Unique `(facility_id, bast_number)`. Index `(distribution_id)`.

`facility_id` diambil dari `distributions.from_facility_id` saat BAST dibuat.

### 6.6 `bast_discrepancies`

`id, bast_id FK, distribution_item_id FK, qty_short_base, reason varchar(32) (damaged, lost, short_shipped), notes`.
Index `(bast_id, distribution_item_id)`. Memicu ledger `SHORTAGE`.

**Aturan BAST (dipertahankan v1.4, ditegaskan v1.5):** BAST menulis `DISTRIBUTION_IN` sebesar qty
SBBK (bukan qty diterima) lalu `SHORTAGE` sebesar selisih, sehingga `balance_after_base` terakhir
sama dengan qty fisik diterima dan selisih tetap tercatat tanpa menghapus baris.

## 7. Pemakaian & LPLPO

### 7.1 `usages`

| Kolom             | Tipe                               | Keterangan                                                                 |
| :---------------- | :--------------------------------- | :------------------------------------------------------------------------- |
| id                | bigint PK                          |                                                                            |
| facility_id FK    |                                    |                                                                            |
| stock_lot_id FK   |                                    |                                                                            |
| drug_id FK        |                                    |                                                                            |
| qty_base          | DECIMAL(18,4)                      |                                                                            |
| unit_label        | varchar(50) nullable               | poli/UGD/luar gedung (label saja)                                          |
| activity_type     | varchar(32)                        | `prescription`, `procedure`, `outreach`, `damaged`, `expired`, `shrinkage` |
| fund_source_id FK |                                    |                                                                            |
| used_at date      |                                    |                                                                            |
| voided_at         | timestamp nullable                 | void pemakaian (FR-17/BR-07)                                               |
| voided_by         | bigint nullable                    | user yang mem-void                                                         |
| void_reason       | text nullable                      | alasan wajib saat void                                                     |
| void_ledger_id    | bigint nullable FK -> stock_ledger | BARU v1.5, ledger `USAGE_VOID`                                             |
| created_by FK     |                                    |                                                                            |
| timestamps        |                                    |                                                                            |

Index: `(facility_id, used_at)`, `(drug_id, used_at)`, `(facility_id, voided_at)`. Dokumen asli
tidak diedit/dihapus; void menulis ledger `USAGE_VOID` dan mengembalikan qty ke lot asal, dan
menyimpan ID ledger-nya di `void_ledger_id`.

### 7.2 `lplpo_reports`

`id, facility_id FK, period_month (date first-of-month), period_type varchar(16) (MONTHLY, QUARTERLY), status, generated_by, submitted_at nullable, approved_by nullable, timestamps`.
Unique `(facility_id, period_month, period_type)`.

### 7.3 `lplpo_lines`

| Kolom              | Tipe                   | Keterangan                     |
| :----------------- | :--------------------- | :----------------------------- |
| id                 | bigint PK              |                                |
| lplpo_report_id FK |                        |                                |
| drug_id FK         |                        |                                |
| stock_start_base   | DECIMAL(18,4)          | terkunci ke periode sebelumnya |
| received_base      | DECIMAL(18,4)          |                                |
| provision_base     | DECIMAL(18,4)          | kolom biasa: start + received  |
| usage_base         | DECIMAL(18,4)          |                                |
| stock_end_base     | DECIMAL(18,4)          | kolom biasa: provision - usage |
| stock_optimum_base | DECIMAL(18,4)          | SO = SK+SWK+SWT+SP             |
| requested_base     | DECIMAL(18,4)          | max(0, SO - stock_end)         |
| granted_base       | DECIMAL(18,4) nullable |                                |
| per_fund_json      | json nullable          | kolom 11-16 LPLPO              |
| note               | text nullable          |                                |

Index `(lplpo_report_id, drug_id)`.

**Perbaikan v1.5 — chaining:**

- `stock_start_base` pada periode `M` HARUS sama dengan `stock_end_base` pada periode `M-1` untuk
  `facility_id + drug_id` yang sama.
- Jika tidak ada laporan `M-1`, `stock_start_base` diambil dari saldo ledger per akhir bulan
  sebelumnya, bukan input manual.
- `granted_base` jika diisi wajib `granted_base <= requested_base` atau beri alasan di `note`.

### 7.4 `lplpo_sub_units`

`id, lplpo_report_id FK, sub_unit_facility_id FK, snapshot_json json, timestamps`. Menyimpan angka
final per Pustu agar konsolidasi tidak berubah retroaktif. Index
`(lplpo_report_id, sub_unit_facility_id)`.

## 8. Perencanaan & Prediksi

### 8.1 `rkos`, `rko_lines`

Header:
`id, facility_id, year smallint, version int default 1, source_channel (VIA_IFK / SELF_MANAGED), status, submitted_at, verified_by nullable, verified_at, rejection_note, created_by nullable, timestamps`.
Unique `(facility_id, year, version)`. Index `(facility_id, year, version)`,
`(facility_id, status)`.

**Perbaikan v1.5 — versioning:**

- `draft` dan `rejected` boleh edit versi yang sama.
- Jika RKO `verified` atau `sent` perlu revisi, buat versi baru `version + 1` dengan status `draft`,
  salin lines dari versi sebelumnya.
- Hanya satu versi yang boleh `verified` atau `sent` untuk satu `(facility_id, year)`.

Line:
`id, rko_id, drug_id, avg_usage_12m, buffer_pct, lead_time_months, stock_end_base, need_base DECIMAL (kolom biasa), justification text nullable`.
Index `(rko_id, drug_id)`. `created_by` di header menyimpan pembuat agar SoD pembuat != verifikator
dapat ditegakkan.

Rumus `need_base` (kolom biasa, dihitung service):
`need_base = max(0, avg_usage_12m * (1 + buffer_pct) * lead_time_months - stock_end_base)` —
sesuaikan dengan rumus yang dipakai di PRD jika berbeda, tapi satu rumus ini dipakai di semua
tempat.

### 8.2 `forecast_datasets` (snapshot data latih — wajib audit)

Menyimpan data input apa adanya agar prediksi bisa direproduksi / diaudit walau data historis
berubah.

| Kolom                    | Tipe          | Keterangan                                    |
| :----------------------- | :------------ | :-------------------------------------------- |
| id                       | bigint PK     |                                               |
| facility_id FK           |               |                                               |
| drug_id FK               |               |                                               |
| window_start, window_end | date          | rentang 12 bulan input                        |
| series_json              | json          | array 12 nilai base unit berurutan            |
| min_value, max_value     | DECIMAL(18,4) | hasil normalisasi, dipakai saat denormalisasi |
| source                   | varchar(16)   | `LPLPO`, `LEDGER`, `MIXED`                    |
| data_hash                | char(64)      | SHA-256 series, deteksi data berubah          |
| created_at               | timestamp     |                                               |

Index: `(facility_id, drug_id, window_end)`.

### 8.3 `forecast_models`

| Kolom                              | Tipe                          | Keterangan                            |
| :--------------------------------- | :---------------------------- | :------------------------------------ |
| id                                 | bigint PK                     |                                       |
| facility_id FK                     |                               |                                       |
| drug_id FK                         |                               |                                       |
| dataset_id FK -> forecast_datasets |                               | bukti data latih                      |
| architecture                       | varchar(16)                   | `12-12-1` (fallback `12-13-1`)        |
| activation                         | varchar(16) default `sigmoid` |                                       |
| learning_rate                      | DECIMAL(6,4)                  | default 0.1                           |
| max_epochs                         | smallint                      | default 1000                          |
| target_error                       | DECIMAL(10,6) nullable        | early-stop                            |
| split_ratio                        | DECIMAL(4,2)                  | default 0.70                          |
| random_seed                        | int nullable                  | reproduksibilitas                     |
| weights_json                       | longtext                      | bobot akhir (terenkripsi tidak wajib) |
| mape, smape                        | DECIMAL(6,2) nullable         | evaluasi (%)                          |
| mse                                | DECIMAL(10,6) nullable        |                                       |
| rmse                               | DECIMAL(10,6) nullable        |                                       |
| status                             | varchar(16)                   | `training`, `ready`, `failed`         |
| failure_reason                     | varchar(255) nullable         |                                       |
| model_version                      | int                           | increment per obat                    |
| trained_by                         | bigint nullable FK -> users   | job/system = null                     |
| trained_at                         | timestamp nullable            |                                       |
| timestamps                         |                               |                                       |

Unique `(facility_id, drug_id, model_version)`. Index `(facility_id, drug_id, status)`.

**Perbaikan v1.5 — fallback:** jika training `12-12-1` gagal mencapai `target_error` setelah
`max_epochs`, coba `12-13-1` sekali, simpan keduanya untuk dibandingkan metriknya. Jangan menimpa
model pertama.

### 8.4 `forecast_train_logs` (konvergensi per epoch)

| Kolom                | Tipe                  | Keterangan      |
| :------------------- | :-------------------- | :-------------- |
| id                   | bigint PK             |                 |
| forecast_model_id FK |                       |                 |
| epoch                | smallint              |                 |
| mse                  | DECIMAL(10,6)         | error epoch ini |
| learning_rate        | DECIMAL(6,4) nullable | jika decay      |
| logged_at            | timestamp             |                 |

Unique `(forecast_model_id, epoch)`. Dipakai untuk grafik konvergensi (rujuk GUI jurnal).

**Perbaikan v1.5:** simpan tiap 10 epoch, maksimal 100 baris untuk `max_epochs = 1000`. Jangan tulis
tiap epoch agar tabel tidak membengkak.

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

**Perbaikan v1.5 — rumus:**
`error_pct = ABS(actual_base - predicted_base) / NULLIF(actual_base, 0) * 100`. Jika
`actual_base = 0`, isi NULL.

### 8.6 `pustu_draft_needs`

`id, facility_id (Pustu), period_year smallint, drug_id, consumed_base, stock_end_base, visit_count int nullable, morbidity_note varchar(255) nullable, timestamps`.
Index `(facility_id, period_year)`. Unique `(facility_id, period_year, drug_id)`.

> Batas scope (mengikat): tidak ada tabel diagnosis/penyakit, tidak ada tabel tren epidemiologi.
> Input Pustu tetap 2 field angka (kunjungan + catatan morbiditas) sesuai FR-08.

## 9. Karantina, Retur, Pemusnahan

### 9.1 `quarantine_lots`

`id, stock_lot_id FK unique, facility_id, reason (expired, damaged), quarantined_at, label_code, timestamps`.
Unique `(facility_id, label_code)`. Index `(facility_id, reason)`.

### 9.2 `returns` + `return_items` (DIUBAH v1.5 — multi-lot)

**`returns` (header):**
`id, facility_id, supplier_id nullable, ttrb_no varchar(50), rma_no nullable, status (draft, approved, shipped, completed), approved_by, timestamps`.
Unique `(facility_id, ttrb_no)`.

**`return_items` (BARU v1.5):**
`id, return_id FK, stock_lot_id FK, qty_base DECIMAL(18,4), reason varchar(32) nullable, timestamps`.
Index `(return_id, stock_lot_id)`.

Alasan: satu retur bisa melibatkan banyak batch. Header lama yang langsung pegang satu
`stock_lot_id` memaksa banyak header untuk satu retur gabungan.

### 9.3 `destructions`

`id, facility_id, ba_number, method varchar(64), scheduled_at, executed_at nullable, witness_1, witness_2, witness_role, file_path nullable, status (draft, approved, scheduled, executed, cancelled), approved_by, timestamps`.
Unique `(facility_id, ba_number)`.

`destruction_items`: `id, destruction_id, stock_lot_id, qty_base`. Index
`(destruction_id, stock_lot_id)`.

Aturan: `destruction_items` hanya boleh mengambil `stock_lot_id` dengan `state = QUARANTINE`.
Validasi di service + test.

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
| created_at               | timestamp             | tanpa updated_at                   |

Index: `(user_id, created_at)`, `(event_group, created_at)`, `(subject_type, subject_id)`. Retensi 5
tahun (job arsip, bukan delete).

### 10.2 `document_sequences`

`id, facility_id, doc_type, year smallint, last_number int, timestamps`. Unique
`(facility_id, doc_type, year)`. Untuk nomor dokumen unik berurutan.

Format nomor: `<TIPE>-<KODE_FASILITAS>-<urut 4 digit>/<tahun>` (contoh `SBBK-PKM01-0001/2026`). Kode
fasilitas disertakan agar nomor tetap unik global saat beberapa fasilitas membuat jenis dokumen yang
sama pada tahun yang sama; urutan tetap per fasilitas.

**Perbaikan v1.5 — anti race:** ambil nomor dalam transaksi dengan `lockForUpdate` pada baris
`(facility_id, doc_type, year)`, lalu increment `last_number`. Jangan baca `MAX(number)` dari tabel
dokumen.

## 11. Relasi Inti (ringkas)

```
facilities 1-* users
facilities 1-* facility_user_roles
facilities 1-* budgets *-1 fund_sources
facilities 1-* facility_drug_settings *-1 drugs
drugs 1-* drug_packagings
drugs 1-* drug_prices *-1 fund_sources
purchase_orders 1-* purchase_order_items
purchase_orders 1-* receipts 1-* receipt_items -> stock_lots
stock_lots 1-* stock_ledger
distributions 1-* distribution_items -> stock_in_transit
distributions 1-1 bast 1-* bast_discrepancies
returns 1-* return_items
destructions 1-* destruction_items
lplpo_reports 1-* lplpo_lines / lplpo_sub_units
rkos 1-* rko_lines
forecast_datasets 1-* forecast_models 1-* forecast_train_logs
forecast_models 1-* forecast_runs
facilities 1-* forecast_datasets / forecast_models
```

## 12. Aturan Integritas Wajib (DB-level + Aplikasi)

1. `stock_ledger` immutable: trigger `BEFORE UPDATE` / `BEFORE DELETE` -> `SIGNAL SQLSTATE '45000'`
   di MySQL, guard aplikasi di SQLite.
2. `qty_on_hand_base >= 0` pada `stock_lots` (kecuali state `IN_TRANSIT`).
3. SoD: `purchase_orders.created_by <> approved_by`; `stock_opnames.created_by <> approved_by`. Jika
   fasilitas hanya punya satu orang berwenang, verifikator dari fasilitas induk.
4. `fund_source_id` wajib konsisten antara lot, ledger, dan dokumen sumber (cek aplikasi + trigger
   opsional).
5. `distribution_items.qty_received_base <= qty_issued_base`.
6. Nomor dokumen unik per `(facility_id, doc_type, year)` via `document_sequences` transaksional
   dengan `lockForUpdate`.
7. `expired_date` tidak boleh di masa lalu saat `receipt_items` diposting (kecuali retur/lot lama).
8. Semua FK `ON UPDATE CASCADE ON DELETE RESTRICT`, kecuali `*_items` memakai `ON DELETE CASCADE`
   (lihat §1).
9. `forecast_models.dataset_id` NOT NULL dan `forecast_datasets.series_json` wajib 12 angka (dicek
   aplikasi) — prediksi tanpa snapshot data ditolak.
10. `forecast_models` untuk `(facility_id, drug_id)` hanya boleh satu berstatus `ready`; versi lama
    tetap disimpan (bukan dihapus) untuk audit.
11. ANN dilarang dibuat bila histori < 12 bulan — dicek di service sebelum insert (FR-08).
12. Master data hanya boleh dihapus bila belum direferensikan transaksi. Bila sudah dipakai, admin
    menonaktifkan (`is_active = false`) agar dokumen, ledger, dan laporan historis tetap utuh; guard
    aplikasi `App\Support\MasterDataDeletion` mengembalikan 422 sebelum delete dijalankan.
13. (BARU v1.5) `stock_ledger`: satu baris hanya `qty_in_base > 0` ATAU `qty_out_base > 0`.
    `balance_after_base` per lot, NULL jika `stock_lot_id` NULL.
14. (BARU v1.5) `lplpo_lines.stock_start_base` periode `M` = `stock_end_base` periode `M-1` untuk
    `facility_id + drug_id` yang sama.
15. (BARU v1.5) `drug_prices`: tidak boleh ada overlap periode untuk `drug_id + fund_source_id` yang
    sama.
16. (BARU v1.5) `destruction_items` hanya dari lot `QUARANTINE`.
17. (BARU v1.5) Receipt `posted` yang dibatalkan wajib via void + ledger `RECEIPT_VOID`, bukan
    delete. Distribusi `issued` yang dibatalkan wajib ledger `DISTRIBUTION_VOID`.
18. (BARU v1.5) Semua kolom turunan adalah kolom biasa, bukan generated column. Service menghitung,
    test memverifikasi.

Status implementasi (2026-12-03): butir 1, 2, 4, 5 sudah diimplementasikan sebagai trigger/CHECK
migration untuk MySQL (`2026_11_30_153200_add_integrity_constraints`); butir 3, 7, 9, 10, 11
ditegakkan di layer aplikasi. Butir 13-18 baru di v1.5, wajib ditegakkan di layer aplikasi + test
untuk SQLite dan MySQL. Catatan ledger distribusi: BAST menulis `DISTRIBUTION_IN` sebesar qty SBBK
(bukan qty diterima) lalu `SHORTAGE` sebesar selisih, sehingga `balance_after_base` terakhir sama
dengan qty fisik diterima dan selisih tetap tercatat tanpa menghapus baris.

## 13. Catatan Verifikasi

- Skema ini belum memuat tabel integrasi eksternal (e-Monev, e-Katalog, SIPNAP) — sesuai PRD §1.2
  poin 1 (Fase 2).
- Tabel `pustu_draft_needs` sengaja minimal (angka + 2 field morbiditas), tanpa tabel
  penyakit/diagnosis (anti scope-creep FR-08/09).
- Prediksi memakai 5 tabel: `forecast_datasets` (snapshot data latih, wajib untuk audit/reproduksi),
  `forecast_models` (bobot + hyperparameter + metrik), `forecast_train_logs` (konvergensi per epoch
  untuk grafik), `forecast_runs` (prediksi vs aktual), `pustu_draft_needs` (usulan angka Pustu).
- Tidak ada tabel depo internal (UGD/rawat jalan) — pemakaian dicatat agregat (FR-19).
- Karantina memindahkan `stock_lots.state` menjadi `QUARANTINE` tanpa mengubah qty (ledger hanya
  mencatat keluar saat retur `RETURN_OUT` atau pemusnahan `DESTRUCTION`); label `QRN` unik per
  fasilitas. Pemusnahan hanya boleh dari lot `QUARANTINE`.
- Seeder master obat memakai ±42 item Fornas FPKTP dengan `kfa_*_code` NULL: kode KFA riil hanya
  tersedia via KFA Browser ber-autentikasi, diisi saat integrasi SATUSEHAT (Fase 2). Harga & nomor
  izin PBF bersifat fiktif sampai verifikasi Dinkes (ROADMAP §4).

## 14. Urutan Migrasi yang Disarankan

1. Master: `facilities`, `fund_sources`, `suppliers`, `drugs`, `facility_drug_settings`,
   `drug_packagings`, `drug_prices`, `budgets`.
2. Identitas: `users`, `facility_user_roles`, `sessions`, `notifications`.
3. Pengadaan: `purchase_orders`, `purchase_order_items`, `receipts`, `receipt_items`.
4. Stok: `stock_lots`, `stock_ledger`, `stock_in_transit`, `stock_opnames`, `stock_opname_lines`.
5. Distribusi: `stock_requests`, `stock_request_items`, `distributions`, `distribution_items`,
   `bast`, `bast_discrepancies`.
6. Pemakaian & LPLPO: `usages`, `lplpo_reports`, `lplpo_lines`, `lplpo_sub_units`.
7. Perencanaan: `rkos`, `rko_lines`, `forecast_datasets`, `forecast_models`, `forecast_train_logs`,
   `forecast_runs`, `pustu_draft_needs`.
8. Karantina/Retur/Musnah: `quarantine_lots`, `returns`, `return_items`, `destructions`,
   `destruction_items`.
9. Audit: `audit_logs`, `document_sequences`.
10. Terakhir: jalankan test integritas di SQLite DAN MySQL sebelum rilis. Test MySQL wajib mencakup
    trigger immutable ledger, CHECK, dan `document_sequences` konkuren.
