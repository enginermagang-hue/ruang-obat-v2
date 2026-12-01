# Product Requirements Document (PRD): Ruang Obat

| Atribut Dokumen      | Detail                                                                                                                                                                                                                     |
| :------------------- | :------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Nama Produk**      | Ruang Obat (Sistem Informasi Manajemen Logistik & Stok Obat Berjenjang)                                                                                                                                                    |
| **Versi Dokumen**    | 1.4 (Penyeragaman Enum Inggris — Draft untuk Verifikasi)                                                                                                                                                                   |
| **Versi Sebelumnya** | 1.3, 1.2, 1.1, 1.0                                                                                                                                                                                                         |
| **Target Pengguna**  | Dinas Kesehatan (IFK/UPTD Farmasi), Rumah Sakit Daerah (IFRS), Puskesmas Induk, Puskesmas Pembantu (Pustu)                                                                                                                 |
| **Standar Regulasi** | Permenkes 74/2016 jo. 26/2020 (Puskesmas), Permenkes 72/2016 (RS), Permenkes 5/2019 (RKO & e-Katalog), Juknis RKO Kemenkes 2023/2024, KMK ILP 2015/2023, Pedoman Pengelolaan Obat Publik Depkes 2002, Juknis Yankefar 2019 |
| **Status**           | Draft Revisi — Belum Final, Menunggu Verifikasi Dinas & Apoteker Penanggung Jawab                                                                                                                                          |

> Catatan revisi: v1.0 berstatus `Final Baseline` dicabut. Hasil pembandingan referensi menemukan 1 kesalahan hierarki fatal (RS disamakan Puskesmas) + formula LPLPO/SO tidak lengkap + inkonsistensi RBAC/SoD. Dokumen ini memperbaiki semuanya tanpa mengubah tujuan produk.

### Riwayat Perubahan

| Versi | Tanggal    | Perubahan Utama                                                                                                                                                                                                               |
| :---- | :--------- | :---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1.0   | Baseline   | Terbit awal                                                                                                                                                                                                                   |
| 1.1   | 2026-11-30 | Perbaiki dasar hukum; pecah peran RS (mandiri vs program); perbaiki rumus LPLPO/SO standar Depkes; perjelas PO committed/actual + SBBK/BAST + retur/musnah; harmonisasi RBAC & 2FA; buat NFR terukur; hapus RKO mandiri Pustu |
| 1.2   | 2026-11-30 | Pembedaan VIA_IFK vs SELF_MANAGED per sumber dana untuk RS-BLUD & PKM-BLUD: RKO tetap wajib via Dinas; permintaan rutin ke IFK hanya untuk VIA_IFK, SELF_MANAGED via PO sendiri                                               |
| 1.3   | 2026-11-30 | Klarifikasi ringan peran Pustu: penanggung jawab RKO Tim + Apoteker PJ, 2 field morbiditas di draf Pustu, definisi Induk vs Sub-Unit; tanpa modul rakor/depo internal                                                         |
| 1.4   | 2026-11-30 | Seragamkan nilai enum teknis ke Inggris (`SELF_MANAGED`, `submitted`, `verified`, `sent`, `ROUTINE`, `MONTHLY`); label Indonesia di lapisan tampilan; PO status +`submitted`                                                  |

---

## 1. Ringkasan Eksekutif & Batasan Ruang Lingkup

### 1.1. Latar Belakang & Tujuan

**Ruang Obat** adalah aplikasi manajemen rantai pasok (_supply chain_) kefarmasian pemerintah daerah yang mengintegrasikan siklus perencanaan, pengadaan, penerimaan, distribusi berjenjang, pencatatan pemakaian, hingga pelaporan obat secara terpadu. Sistem ini dirancang untuk mencegah kekosongan obat (_stockout_), meminimalkan obat kedaluwarsa melalui metode FEFO, menjaga akuntabilitas penggunaan anggaran per sumber dana, serta mengotomatiskan pelaporan bulanan (LPLPO) dan perencanaan tahunan (RKO) sesuai Juknis Kemenkes.

### 1.2. Batasan Ruang Lingkup (_Scope Boundaries_)

1. **Pengadaan Administratif + Jejak e-Katalog (Non-Payment):** Modul _Purchase Order_ (PO) adalah rekam jejak administratif internal dan pengikat pagu (committed/actual). Bukan _payment gateway_/akuntansi keuangan daerah. PO internal wajib menyimpan referensi dokumen eksternal: nomor Surat Pesanan (SP) e-Katalog, DPA, faktur supplier. Integrasi API LKPP/e-Katalog adalah Fase 2 (di luar scope v1.3).
2. **Pemakaian Berbasis Logistik:** Pencatatan pemakaian untuk mutasi keluar (_inventory tracking_) dan LPLPO, bukan SIMRS/RME. Tidak mencatat diagnosis/tindakan pasien.
3. **RS Tidak Sama Dengan Puskesmas:** RSUD memiliki IFRS sistem satu pintu (Permenkes 72/2016) dan pengadaan mandiri BLUD/APBD-RS via e-Katalog. Alur `RS minta obat rutin ke IFK` **tidak berlaku** kecuali obat program. Lihat §2.
4. **Obat Khusus & Cold-Chain:** Narkotika/psikotropika (wajib SIPNAP), vaksin cold-chain 2–8°C, dan obat program (TB/HIV/malaria) dicatat di sistem yang sama tetapi pelaporan khusus (SIPNAP, PWS) dan pemusnahan dengan saksi adalah integrasi/prosedur manual Fase 2. Sistem wajib tidak memblokir, tapi menandai flag khusus.
5. **Retur & Pemusnahan Masuk Scope:** Retur ke PBF/distributor dan pemusnahan dengan Berita Acara (BA) adalah bagian wajib §3.8, bukan out-of-scope, karena menentukan saldo karantina.

---

## 2. Arsitektur Hierarki Fasilitas & Aktor Pengguna

Sistem memakai pohon `parent_id` dinamis, tetapi **aturan alur dibedakan per jenis fasilitas** (tidak boleh hanya mengandalkan parent):

| Tingkat     | Entitas                                                  | Induk (`parent_id`)                                                  | Peran dalam Rantai Pasok                                                                                                                                                                                                                                                                                                                                                    |
| :---------- | :------------------------------------------------------- | :------------------------------------------------------------------- | :-------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Tier 1**  | **Dinas Kesehatan (Gudang IFK/UPTD Farmasi)**            | `NULL`                                                               | Kelola master, verifikasi RKO berjenjang, terbit PO ke PBF via e-Katalog (SP), terima pusat, kelola pagu per sumber dana, distribusi ke Puskesmas (rutin) + ke RS **hanya obat program**.                                                                                                                                                                                   |
| **Tier 2a** | **Rumah Sakit (IFRS, termasuk BLUD)**                    | Dinas Kesehatan (administratif/verifikasi RKO, bukan logistik rutin) | **RKO wajib via Dinas (semua sumber).** **Jalur SELF_MANAGED (utama, sumber SELF_MANAGED/BLUD):** PO sendiri ke PBF, terima sendiri, kelola stok IFRS. **Jalur VIA_IFK (program):** ajukan permintaan obat program ke IFK, terima via SBBK, laporkan pemakaian program. Tidak mengajukan obat rutin/SELF_MANAGED ke IFK.                                                    |
| **Tier 2b** | **Puskesmas Induk (termasuk BLUD)**                      | Dinas Kesehatan (verifikasi RKO + pemasok VIA_IFK)                   | **RKO wajib via Dinas (semua sumber).** **Jalur VIA_IFK:** LPLPO rutin/program ke IFK, terima via SBBK+BAST. **Jalur SELF_MANAGED (BLUD/kapitasi):** PO sendiri ke PBF, penerimaan mandiri, lapor realisasi ke Dinas (tanpa minta ke IFK). Tetap distribusi ke Pustu/Puskel/Posyandu, validasi opname Pustu, rekap LPLPO gabungan (pisahkan sheet VIA_IFK vs SELF_MANAGED). |
| **Tier 3**  | **Pustu ( + Puskel/Polindes/Posyandu sebagai sub-unit)** | Puskesmas Induk                                                      | Ajukan **LPLPO Sub-Unit** ke Puskesmas Induk, terima distribusi, catat pemakaian. **Tidak menyusun RKO mandiri ke e-Monev.** Kebutuhan Pustu berupa draf internal yang dikonsolidasikan Puskesmas. Distribusi langsung IFK→Pustu hanya boleh atas persetujuan tertulis Kepala Puskesmas Induk (kasus geografis khusus).                                                     |

> Referensi: Tupoksi IFK layani Puskesmas + jaringan (Kupang, Temanggung, Tana Tidung); RS dilayani hanya program (Sidenreng Rappang, Pematangsiantar); Puskesmas BLUD beli mandiri ke PBF (Jember 2025); LPLPO induk = kompilasi sub-unit rangkap 3 (KMK ILP, PKM Pauh/Sewon).

---

## 3. Spesifikasi Kebutuhan Fungsional (_Functional Requirements_)

### 3.1. Autentikasi, Keamanan & Kontrol Akses

- **FR-01 (Login Google Terbatas + Provisioning):** Google OAuth 2.0 whitelist email oleh Administrator. Wajib ada: (a) akun bootstrap admin awal via seed terkontrol, (b) prosedur reset/lockout, (c) akun darurat break-glass tercatat audit. OAuth butuh internet — untuk Pustu low-bandwidth sediakan sesi cache + mode baca-stok offline terbatas (lihat NFR). Semua user baru default non-aktif sampai whitelist.
- **FR-02 (2FA TOTP Berbasis Peran — Mengikat):** Kebijakan tunggal berbasis **risiko peran**, bukan gedung: **Wajib** untuk Admin Dinas, Kepala Gudang/IFRS, Apoteker PJ, Pembuat PO, Penyetuju PO/Opname/LPLPO. **Opsional** untuk operator pemakaian/stok baca. TOTP (RFC 6238, Authenticator/Authy), secret AES-256 at-rest, _recovery codes_ hashed sekali pakai (min. 8 kode). Tabel RBAC §4.E wajib mengikuti definisi ini.
- **FR-03 (RBAC & Isolasi Data):** Least-privilege + isolasi `fasilitas_id`. Aturan: user hanya lihat stok fasilitas sendiri; induk boleh lihat agregat anak (tanpa ubah stok anak langsung kecuali distribusi). Manajemen user & hierarki hanya Admin Dinas. Lihat matriks §4.
- **FR-04 (Audit Trail):** Catat otomatis: (a) auth: login/logout/gagal, ganti 2FA, IP, user-agent, hasil; (b) mutasi: PO, penerimaan, distribusi/SBBK, terima/BAST, pemakaian, opname, retur, musnah, master — dengan `who/when/IP/doc-ref/before-after`. Login tidak pakai before/after. Retensi min. 5 tahun (ikuti retensi resep). Pustu minimal `R(Own)` atas lognya sendiri.

### 3.2. Master Data & Konversi Satuan

- **FR-05 (Sumber Dana & Pagu):** Referensi sumber dana: APBN, APBD-I, APBD-II, DAK, BOK, BLUD/RS, JKN/Kapitasi, Hibah/Program, Lainnya. Setiap sumber dana wajib punya atribut `tipe_penyaluran: VIA_IFK vs SELF_MANAGED` (VIA_IFK = disalurkan via Gudang IFK dengan LPLPO/SBBK; SELF_MANAGED = dibelanjakan sendiri via PO BLUD/e-Katalog). Pagu tahunan per `(tahun, sumber dana, pemilik: Dinkes/RS/Puskesmas-BLUD)`. Mutasi, SBBK, LPLPO selalu bawa atribut sumber dana (kolom 11–16 format LPLPO-LB2). Aturan: RKO tetap wajib via Dinas untuk semua tipe (Permenkes 5/2019); yang dibedakan hanya jalur pemenuhan (minta ke IFK vs PO sendiri).
- **FR-06 (Obat, KFA & Konversi):** Simpan: kode KFA sesuai level SATUSEHAT — **POV 92xxxxxx untuk perencanaan, POA 93xxxxxx / POAK 94xxxxxx untuk pengadaan/penerimaan**, plus BZA 91xxxxxx untuk zat aktif; nama generik + dagang, kekuatan, bentuk sediaan, satuan UCUM, kategori ABC-VEN, flag LASA/high-alert/narkotika/vaksin. Matriks konversi **per-SKU per-kemasan** (contoh generik: `1 Dus = 10 Box, 1 Box = 10 Strip, 1 Strip = N Tablet` dengan N per produk, bukan asumsi 10). Semua saldo & ledger disimpan dalam **base unit** (tablet/ml terkecil) dengan aturan pembulatan eksplisit (round-half-up, tolak konversi pecahan <1 base unit). Harga simpan per `(obat, sumber dana)` untuk audit.
- **FR-07 (Satuan, Kategori, Supplier & Fasilitas):** Satuan kemasan, kategori farmakologi/program, PBF (nama, izin PBF/CDOB, kontak), fasilitas (`tipe: DINKES/RS/PKM/PUSTU`, `parent_id`, status BLUD, akun e-Monev). Non-aktif (soft-delete) bukan hapus fisik jika sudah dipakai transaksi.

### 3.3. Perencanaan (RKO) & Prediksi

- **FR-08 (Prediksi — Pelengkap, Bukan Pengganti Metode Wajib):** AI time-series (tetapkan satu: mis. ETS/ARIMA musiman, dokumentasikan di SRS) hanya sebagai draf. Input wajib sama dengan metode konsumsi: stok awal, penerimaan, pengeluaran/rata-rata, sisa, rusak/ED, sisa ED aktif tahun depan, kekosongan, lead time, buffer, usulan unit bawah, relokasi. Fallback: (a) data ≥6 bln → time-series; (b) 3–6 bln → **Moving Average 3 bln**; (c) <3 bln/tanpa riwayat → **morbiditas/proxy + justifikasi manual wajib**. Data kunjungan + pola penyakit per wilayah Pustu dipakai sebagai info pendukung metode morbiditas/proxy, diinput sebagai 2 field angka di draf Pustu (bukan modul epidemiologi). Semua prediksi simpan versi + parameter agar bisa diaudit vs realisasi.
- **FR-09 (RKO Tahunan Berjenjang via e-Monev — Wajib untuk BLUD & Non-BLUD):** Berlaku untuk RS-BLUD, PKM-BLUD, dan non-BLUD (Permenkes 5/2019 Ps.3). Alur: `Draf AI/konsumsi di Fasyankes → hitung konsumsi A=(B+C+D)-E (B=rata2×12, C=buffer 10–20%, D=lead time×rata2, E=sisa layak ED) → justifikasi jika deviasi besar/tambah item baru → kirim Fasyankes→Dinkes Kab/Kota→Prov→Kemenkes`. Dinas berperan sebagai verifikator, bukan selalu pemasok. Deadline mengikuti Permenkes 5/2019 (April tahun sebelumnya, tanggal pasti configurable). Format kolom e-Monev dikunci (tidak boleh ubah nama/tambah kolom). Status enum: `draft → submitted → verified → rejected (dengan catatan) → sent`. Pustu tidak kirim RKO sendiri; kebutuhannya berupa draf angka (konsumsi+sisa) sebagai lampiran. Penanggung jawab RKO adalah Tim Perencanaan Obat Puskesmas diketuai Apoteker PJ. Rakor pembahasan draf dilakukan offline di luar sistem. Pembedaan VIA_IFK vs SELF_MANAGED tidak mengubah kewajiban RKO, hanya menentukan referensi pemenuhan di FR-10/FR-14.

### 3.4. Pengadaan (PO) & Realisasi Anggaran

- **FR-10 (PO + SoD Maker-Checker + VIA_IFK vs SELF_MANAGED):** PO dibuat Dinas (untuk IFK, sumber VIA_IFK) atau IFRS/RS-BLUD dan Puskesmas-BLUD (untuk sumber SELF_MANAGED) dengan referensi RKO, sumber dana, item dalam satuan kemasan (POAK). Peran dipisah: **Pembuat PO (C,U) ≠ Penyetuju PO (A)**. Admin Dinas tidak boleh merangkap keduanya pada PO yang sama. PO simpan referensi eksternal SP e-Katalog/DPA. Split-PO untuk hindari pagu dideteksi (peringatan jika satu obat satu sumber dipecah <7 hari). Validasi: `PO IFK hanya untuk sumber VIA_IFK; PO Mandiri hanya untuk sumber SELF_MANAGED dan cek pagu BLUD pemilik, bukan pagu Dinkes`.
- **FR-11 (Committed vs Actual per Termin):** (1) **Committed:** saat PO disetujui, kunci `min(pagu sisa, total PO)`. Tolak approve jika over-budget. (2) **Actual:** tiap penerimaan termin menambah `qty_terima_base × harga_faktur`. Selisih harga/qty vs PO dicatat variance. Cancel/void PO melepas committed yang belum actual (dengan BA + audit). Retur mengurangi actual. Dashboard pagu tampilkan `pagu, committed, actual, sisa`.

### 3.5. Penerimaan Gudang

- **FR-12 (Penerimaan Berbasis PO/SP):** Referensi PO/SP aktif, dukung partial multi-termin. Cek fisik wajib: jenis, jumlah kemasan, batch, ED, kondisi, vs SBBK/faktur/SP. Tolak/retur parsial boleh per baris. Status PO: `draft → submitted → approved → partial → closed/cancelled`. Penerimaan melebihi sisa qty PO ditolak (422) dan item `condition = damaged` langsung masuk karantina saat posting (BR-08), bukan stok tersedia.
- **FR-13 (Batch/ED Imutabel per Sumber):** Per baris terima wajib: Nomor Batch, ED (aturan: ED bulan saja = hari terakhir bulan itu), qty kemasan → konversi base unit, sumber dana, harga. Kunci stok unik: `(fasilitas_id, obat_id, batch, ED, sumber_dana)`. Batch sama beda sumber = baris stok terpisah. Bedakan ED pabrik vs BUD racikan/buka kemasan.

### 3.6. Permintaan & Distribusi Berjenjang

- **FR-14 (Permintaan Sesuai Jalur + Tipe Penyaluran):** Validasi keras berlapis: (a) Pustu→Puskesmas Induk saja (tolak + arahkan jika ke Dinkes). (b) Puskesmas→IFK hanya untuk sumber `VIA_IFK`; jika sumber `SELF_MANAGED` sistem block dengan pesan `buat PO mandiri, bukan permintaan ke IFK`. (c) RS→IFK **hanya untuk obat program / sumber VIA_IFK** (tipe `PROGRAM`); obat rutin / sumber SELF_MANAGED via PO mandiri RS, bukan permintaan IFK. Pengecualian IFK→Pustu langsung butuh izin Kepala PKM. RKO tetap wajib via Dinas untuk semua tipe.
- **FR-15 (FEFO + Override Terkendali):** Rekomendasi default urut ED terdekat layak pakai (skip ED < lead-time distribusi + buffer). FIFO hanya untuk non-ED. Kombinasi FEFO+FIFO + flag LASA (beri jarak/penanda). Override beda batch wajib isi alasan + butuh approve (Kepala Gudang) + log. Stok ED ≤ threshold near-ED tidak disarankan keluar kecuali darurat + approve.
- **FR-16 (SBBK + BAST + In-Transit Seimbang):** Dua tahap atomik: (1) **Kirim:** terbit **SBBK** (nomor unik, item, batch/ED, qty base+kemasan, sumber dana, harga) → stok pengirim kurang, `In-Transit +`. Cetak SBBK + **BAST**. (2) **Terima:** cek fisik vs SBBK → **Terima penuh / Terima parsial + Berita Acara Selisih** → In-Transit kurang, stok penerima tambah sesuai terima. Selisih/rusak kirim dicatat sebagai mutasi `susut-kirim` (bukan dihapus) sehingga ledger balance. Tanpa BAST bertanda tangan, status tetap In-Transit dan masuk aging.

### 3.7. Pemakaian & LPLPO

- **FR-17 (Pemakaian Cepat):** Scan/pilih obat (base unit), qty, sumber dana otomatis FEFO, unit/poli/kegiatan (termasuk luar gedung). Potong real-time dalam transaksi ACID. Untuk RS, ini bukan resep individual, hanya agregat unit.
- **FR-18 (LPLPO Standar Depkes — Mengikat):** Kolom wajib: `Stok Awal | Penerimaan | Persediaan (=Awal+Penerimaan) | Pemakaian | Sisa (=Persediaan-Pemakaian) | Stok Optimum | Permintaan | Pemberian | per-Sumber-Dana | Keterangan`. Rusak/ED bukan pengurang langsung di rumus Sisa, melainkan mutasi keluar terpisah + lampiran. Rumus standar:
    ```
    SO = SK + SWK + SWT + SP
    Permintaan = max(0, SO - SS)
    SK = pemakaian periode berjalan (atau rata2 × periode distribusi)
    SWK = kebutuhan selama waktu kosong, SWT = lead time × rata2, SP = buffer (default 10–20% configurable per ABC-VEN)
    ```
    Periode distribusi configurable (bulanan/triwulanan — default bulanan, Jambi triwulan didukung). Sistem tampilkan usulan (`*usulan`) jika Permintaan kosong, dan catat koreksi opname otomatis di Keterangan. Contoh hitung wajib ada di SRS lampiran.
- **FR-19 (Konsolidasi Tanpa Double-Count — Definisi Ringan):** Definisi mengikat: `Induk = satu agregat Gudang Farmasi PKM (dikelola Apoteker). Pemakaian UGD/rawat jalan/KIA dicatat sebagai pemakaian agregat, bukan stok per depo. Sub-Unit = hanya eksternal (Pustu/Puskel/Poskesdes/Polindes) yang punya LPLPO sub-unit. LPLPO PKM = stok & mutasi Gudang + sum(Sub-Unit eksternal), excl. In-Transit belum BAST.` Dilarang membuat fasilitas stok terpisah untuk UGD/rawat jalan internal (arahkan ke pemakaian). LPLPO Puskesmas tampilkan sheet terpisah Induk vs tiap Pustu. Tampilkan per-sub-unit agar koreksi Pustu (yang sering dihitung non-farmasi) bisa direviu apoteker Puskesmas sebelum kirim ke IFK. Deadline kirim default tgl 10 tiap bulan (configurable).

### 3.8. Inventaris, Opname, Retur & Pemusnahan

- **FR-20 (Stok & Peringatan):** Filter fasilitas/sumber/batch/ED. Indikator: `stok < minimum`, `ED ≤ threshold near-ED (default 6 bln, configurable per kategori; vaksin/urgent boleh beda)`, stok mati, overstock. Metode Traffic-Light disarankan: merah <6 bln, kuning 6–12 bln, hijau >12 bln. Daftar ED ≤6 bln saat opname wajib dipisah + tandai FEFO.
- **FR-21 (Kartu Stok Immutable):** Append-only ledger `(waktu, doc-type, doc-no, obat, batch/ED, sumber, masuk, keluar, saldo_berjalan_base)`. Tidak ada update/delete langsung. Koreksi hanya via dokumen: void dokumen sumber (dengan BA) atau opname. Semua mutasi dalam transaksi DB + idempotency key + check constraint anti-negatif (kecuali akun In-Transit/susut yang diizinkan negatif sementara dengan alert).
- **FR-22 (Opname + Karantina + Retur + Musnah):** (a) Opname berkala (gudang bulanan, satelit 3 bulanan) dengan alasan selisih wajib + bukti (foto opsional). (b) Karantina: ED lewat/rusak → pindah ke `KARANTINA` (tidak tersedia distribusi), simpan di lokasi fisik terpisah + label. Job harian flagging otomatis, **bukan penghapusan otomatis**. (c) Retur PBF: usulkan jika ED 3–6 bln pre-ED sesuai kebijakan PBF (box utuh, batch faktur cocok) dengan dokumen TTRB/RMA. (d) Pemusnahan: daftar + BA Pemusnahan + saksi (Dinkes/BPOM untuk narkotika/psikotropika, tenaga ber-SIP untuk lainnya / pihak-3 berizin). Sampai BA terbit, stok tetap di karantina.

---

## 4. Matriks Hak Akses (_RBAC_)

### 4.1. Legenda

- Operasi: `C` Buat, `R` Lihat/Ekspor, `U` Ubah, `D` Hapus (master data & dokumen draft milik pembuat), `A` Setujui/Verifikasi, `-` Tanpa akses.
- Scope: `(All)` semua fasilitas, `(IFK)` gudang Dinkes, `(Own)` fasilitas sendiri, `(Own+Child)` sendiri + agregat anak (baca saja kecuali distribusi), `(Prog)` khusus obat program untuk RS.

> Prinsip: manajemen user/hierarki hanya Admin. Pembuat ≠ Penyetuju pada PO & opname. Pustu minimal baca log sendiri.

### 4.2. Matriks

#### A. Master & Konfigurasi

| Sub-Modul               | Admin Dinas     | Gudang Dinas | RS (IFRS)           | Puskesmas            | Pustu     |
| :---------------------- | :-------------- | :----------- | :------------------ | :------------------- | :-------- |
| Sumber Dana & Pagu      | `C,R,U,D`       | `R`          | `R (Own, pagu RS)`  | `R (Own)`            | `-`       |
| Obat/Kategori/Konversi  | `C,R,U,D`       | `R` + usul   | `R`                 | `R`                  | `R`       |
| Supplier (PBF)          | `C,R,U,D`       | `R`          | `R (Own vendor RS)` | `R`                  | `-`       |
| Fasilitas & `parent_id` | `C,R,U,D`       | `R`          | `R (Own)`           | `R (Own+Child baca)` | `R (Own)` |
| Pengguna & Whitelist    | `C,R,U,D (All)` | `-`          | `-`                 | `-`                  | `-`       |

#### B. Perencanaan, Pengadaan & Penerimaan

| Sub-Modul           | Admin Dinas                                      | Gudang Dinas                   | RS                                                        | Puskesmas                                          | Pustu                                   |
| :------------------ | :----------------------------------------------- | :----------------------------- | :-------------------------------------------------------- | :------------------------------------------------- | :-------------------------------------- |
| Prediksi AI         | `R (All)`                                        | `R (IFK)`                      | `R (Own)`                                                 | `R (Own+Child)`                                    | `R (Own)`                               |
| RKO                 | `R,A (All, verif akhir, semua sumber)`           | `C,R,U (IFK buffer VIA_IFK)`   | `C,R,U (Own, mandiri+program, tetap via Dinas)`           | `C,R,U (Own+Child konsolidasi, semua sumber)`      | `C (draf kebutuhan, bukan RKO e-Monev)` |
| PO                  | `A (PO IFK VIA_IFK)` + `R (audit PO mandiri)`    | `R`                            | `C,U,D (draft, PO RS SELF_MANAGED sendiri), A (Kadir RS)` | `C,U,D (draft, PO mandiri BLUD/SELF_MANAGED saja)` | `-`                                     |
| Realisasi Anggaran  | `R,A (All VIA_IFK)` + `R (monitor SELF_MANAGED)` | `R (IFK)` + input terima       | `R (Own, pagu RS/BLUD sendiri)`                           | `R (Own, pagu BLUD sendiri untuk SELF_MANAGED)`    | `-`                                     |
| Penerimaan Supplier | `R (audit)`                                      | `C,R,U,D (draft, IFK VIA_IFK)` | `C,R,U,D (draft, Own RS SELF_MANAGED)`                    | `C,R,U,D (draft, Own mandiri/SELF_MANAGED)`        | `-`                                     |

> Catatan SoD + VIA_IFK vs SELF_MANAGED: pada satu PO, user yang `C` tidak boleh `A`. `PO IFK` tolak jika sumber SELF_MANAGED. `PO Mandiri` tolak jika sumber VIA_IFK dan cek pagu pemilik (RS/PKM-BLUD), bukan pagu Dinkes. RKO tidak dibedakan — semua sumber wajib via Dinas (Permenkes 5/2019).
>
> Penerimaan (BR-05) tetap dua peran: input oleh petugas gudang/penerimaan, posting oleh verifikator berbeda — Kepala Gudang (IFK), Kepala RS atau pejabat penyetuju PO (RS mandiri), dan Apoteker PJ (PKM). Pembuat tidak boleh memverifikasi dokumennya sendiri.
>
> Operasi `D` hanya berlaku untuk **draft milik pembuat sendiri** (`created_by`); setelah dokumen diajukan/disetujui/diposting, koreksi memakai cancel/void + BA, bukan hapus (FR-21, BR-07).

#### C. Permintaan & Distribusi

| Sub-Modul                | Admin     | Gudang                 | RS                                                                      | Puskesmas                                                          | Pustu                     |
| :----------------------- | :-------- | :--------------------- | :---------------------------------------------------------------------- | :----------------------------------------------------------------- | :------------------------ |
| Permintaan ke Induk      | `R (All)` | `R`                    | `C,R,U,D (draft, Prog/VIA_IFK ke IFK; SELF_MANAGED block → PO sendiri)` | `C,R,U,D (draft, VIA_IFK ke IFK; SELF_MANAGED block → PO sendiri)` | `C,R,U,D (draft, ke PKM)` |
| Distribusi/SBBK (FEFO)   | `R (All)` | `C,R,U,A (ke PKM)`     | `- (kecuali antar-depo RS, diatur IFRS)`                                | `C,R,U,A (ke Pustu)`                                               | `-`                       |
| Konfirmasi Terima (BAST) | `R (All)` | `R (aging In-Transit)` | `R,A (Prog)`                                                            | `R,A (dari IFK)`                                                   | `R,A (dari PKM)`          |

> Peran peminta: Pustu → `operator_pustu` (ke PKM), Puskesmas → `operator_pkm`/`apoteker_pj` (ke IFK), RS → `apoteker_pj` (IFRS, jalur program ke IFK). Persetujuan tetap milik fasilitas induk; pembuat tidak boleh menyetujui permintaannya sendiri.

#### D. Pemakaian, LPLPO & Stok

| Sub-Modul          | Admin               | Gudang                                           | RS                                          | Puskesmas                                          | Pustu                      |
| :----------------- | :------------------ | :----------------------------------------------- | :------------------------------------------ | :------------------------------------------------- | :------------------------- |
| Pemakaian          | `R (All)`           | `C,R,U (IFK: rusak/ED/susut saja, bukan pasien)` | `C,R,U (Own)`                               | `C,R,U (Own)`                                      | `C,R,U (Own)`              |
| LPLPO              | `R,A (All)`         | `R`                                              | `C,R,U (Own, program)`                      | `C,R,U,A (Own+Child konsolidasi)`                  | `C,R,U (Sub-Unit)`         |
| Daftar Stok & ED   | `R (All)`           | `R (IFK)`                                        | `R (Own)`                                   | `R (Own+Child)`                                    | `R (Own)`                  |
| Kartu Stok         | `R (All)`           | `R (IFK)`                                        | `R (Own)`                                   | `R (Own+Child)`                                    | `R (Own)`                  |
| Opname & Karantina | `R,A (banding All)` | `C,R,U (IFK), A oleh Admin/Kepala`               | `C,R,U (Own), A oleh verifikator ≠ pembuat` | `C,R,U,A (Own+Child, A Pustu; Own perlu A atasan)` | `C,R,U (Own, perlu A PKM)` |
| Retur/Musnah       | `R,A`               | `C,R,U + usul`                                   | `C,R,U (Own)`                               | `C,R,U (Own)`                                      | `usul via PKM`             |

#### E. Keamanan & Audit

| Sub-Modul   | Admin                  | Gudang                 | RS                                               | Puskesmas                               | Pustu                                    |
| :---------- | :--------------------- | :--------------------- | :----------------------------------------------- | :-------------------------------------- | :--------------------------------------- |
| Audit Trail | `R (All)`              | `R (IFK)`              | `R (Own)`                                        | `R (Own+Child)`                         | `R (Own)`                                |
| 2FA/TOTP    | Wajib (peran sensitif) | Wajib (peran sensitif) | Wajib jika pembuat/penyetuju, selainnya opsional | Wajib jika approver, selainnya opsional | Opsional (wajib jika diberi hak approve) |

---

## 5. Aturan Bisnis Inti

| Kode               | Aturan                                    | Implementasi                                                                                                                                                                                                                                                                                                             |
| :----------------- | :---------------------------------------- | :----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **BR-01**          | Isolasi sumber dana komposit              | Kunci stok `(fasilitas, obat, batch, ED, sumber_dana)`. Pindah sumber = mutasi baru + BA, bukan edit. Laporan & SBBK selalu tampilkan sumber.                                                                                                                                                                            |
| **BR-02**          | FEFO terkendali                           | Default FEFO. Override butuh alasan + approve Kepala Gudang + log. FIFO untuk non-ED. LASA/high-alert pisah fisik + label.                                                                                                                                                                                               |
| **BR-03**          | Base-unit tunggal                         | Semua hitung di base unit. Konversi per-SKU, tolak qty pecahan. Harga per sumber dana.                                                                                                                                                                                                                                   |
| **BR-04**          | Validasi hierarki + tipe penyaluran keras | Pustu→PKM saja; RS rutin/SELF_MANAGED→PO mandiri (block minta ke IFK), RS program/VIA_IFK→IFK; PKM VIA_IFK→IFK, PKM SELF_MANAGED→PO mandiri (block minta ke IFK). Sistem block + pesan pengarahan, bukan silent-redirect. Pengecualian IFK→Pustu langsung butuh izin Kepala PKM. RKO selalu ke Dinas terlepas dari tipe. |
| **BR-05**          | SoD pengadaan & penerimaan                | `Gudang` tidak boleh C/U PO. `Pembuat PO` tidak boleh A PO yang sama. `Admin` tidak input terima fisik (hanya audit/approve selisih). Penerimaan butuh 2 peran: input + verifikator.                                                                                                                                     |
| **BR-06**          | Opname berjenjang                         | Pustu `pending → approve PKM` baru eksekusi saldo. PKM/IFK/RS: pembuat ≠ penyetuju. Tanpa approve, selisih tidak mengubah saldo.                                                                                                                                                                                         |
| **BR-07**          | Immutable ledger                          | Tidak ada update/delete baris. Koreksi via void dokumen / opname / BA selisih / retur / musnah. Semua bawa `doc-ref`.                                                                                                                                                                                                    |
| **BR-08** _(baru)_ | ED akhir-bulan & karantina                | ED `YYYY-MM` = hari terakhir bulan itu. ED lewat/rusak → karantina, tidak tersedia jual/distribusi. Musnah/retur butuh BA. Near-ED default 6 bln configurable.                                                                                                                                                           |

---

## 6. Alur Kerja Utama

1. **Perencanaan & Pengadaan (VIA_IFK vs SELF_MANAGED):** `Prediksi (AI+konsumsi) → RKO Fasyankes (wajib semua sumber, BLUD & non-BLUD) → Verifikasi Dinkes Kab/Kota → Prov → Kemenkes (e-Monev, ≤April) → bercabang: (a) VIA_IFK → PO IFK (maker-checker, committed) → SP e-Katalog → Penerimaan IFK (actual) → Stok IFK; (b) SELF_MANAGED → PO Mandiri RS/PKM-BLUD (pagu sendiri) → SP e-Katalog → Penerimaan mandiri → Stok RS/PKM`
2. **Distribusi Berjenjang (hanya VIA_IFK):** `Permintaan VIA_IFK (Pustu→PKM, PKM→IFK, RS-program→IFK; SELF_MANAGED ditolak dengan arahan PO sendiri) → Verifikasi + FEFO → SBBK + In-Transit → Kirim → BAST + cek batch/ED → Terima penuh/parsial + BA Selisih (susut-kirim)`. SLA: LPLPO masuk ≤tgl 10, distribusi terjadwal (mis. 2 PKM/hari), aging In-Transit >7 hari alert. KLB/bencana boleh distribusi tanpa permintaan + catat justifikasi. |
3. **Pelaporan Bulanan:** `Pemakaian harian → LPLPO Sub-Unit → Konsolidasi PKM (Gudang + Sub-Unit eksternal, excl. In-Transit) → Kirim ke IFK → Pemberian + SBBK periode berikut`. |
4. **Retur & Pemusnahan (baru):** `Flag near-ED/ED → Karantina → Usul retur (TTRB/RMA) atau usul musnah → BA + saksi → Eksekusi (retur keluar / musnah) → Ledger + arsip`. |

---

## 7. Kebutuhan Non-Fungsional (Terukur)

- **Transaksi & Konkurensi:** Semua mutasi dalam DB transaction `SERIALIZABLE` atau `REPEATABLE READ + SELECT FOR UPDATE` per baris stok. Idempotency key per dokumen. Check constraint `saldo_base >= 0` (kecuali akun In-Transit/susut dengan alert). Uji: 50 konkurensi potong stok sama → tanpa race, tanpa negatif.
- **Keamanan:** TLS 1.2+, HSTS, OAuth state+PKCE, TOTP RFC 6238 (window ±1), secret & recovery hashed/encrypted AES-256-GCM, bcrypt/argon2 untuk kredensial darurat. Idle timeout 15 menit (configurable 10–30), lockout 5× gagal. Log auth 5 tahun.
- **Low-Bandwidth & Offline:** Halaman operasional Pustu (pemakaian, stok, LPLPO draf) <500KB, TTI <5 dtk di 3G, kerja baca saat putus (cache 24 jam) + antre kirim saat online. OAuth refresh token panjang agar tidak login ulang tiap putus. Target Lighthouse performance ≥80 di throttling 3G.
- **Audit & Ekspor:** PO, SP-ref, SBBK, BAST, BA Selisih, LPLPO (Induk + Sub-Unit), RKO, BA Opname, BA Pemusnahan/TTRB, Realisasi Anggaran → PDF kop instansi + tanda tangan + QR nomor dokumen, dan XLSX mentah untuk BPK/Inspektorat. Nomor dokumen unik berurutan per fasilitas per tahun.

---

## 8. Referensi Normatif & Stack (Wajib Dibaca Saat Desain)

Referensi regulasi: Permenkes 74/2016 jo. 26/2020; Permenkes 72/2016; Permenkes 5/2019; Juknis RKO 2023/2024 + User Manual e-Monev; Juknis Yankefar Puskesmas/RS 2019; KMK ILP 2015/2023; Pedoman Pengelolaan Obat Publik Depkes 2002; Format LPLPO-LB2 & LPLPO Sub-Unit; SOP SBBK/BAST (Surakarta, Aceh Barat, e-SBBK Depok); SATUSEHAT KFA (BZA/POV/POA/POAK).

Stack teknologi: lihat `Tech-Stack.md` v1.0 (Laravel 13 + REST, Blade + Tailwind v4 + Preline + Alpine + Axios, ChartJS lazy, tabel custom tanpa HTMX/DataTable).
